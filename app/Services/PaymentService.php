<?php

namespace App\Services;

use App\Contracts\SnapGateway;
use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\PaymentProofNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public ?string $lastMailError = null;

    public function __construct(private SnapGateway $snap, private CollaborationService $collabs) {}

    /** UMKM membayar tepat sebesar anggaran (gross = amount). Fee 5% dipotong dari sisi talenta. */
    public function checkout(Collaboration $c, User $umkm): Payment
    {
        if ($c->status !== CollaborationStatus::AwaitingPayment) {
            throw ValidationException::withMessages(['payment' => 'Kolaborasi ini tidak sedang menunggu pembayaran.']);
        }

        $existing = $c->payments()->where('status', PaymentStatus::Pending->value)->whereNotNull('snap_token')->latest()->first();
        if ($existing) {
            return $existing;
        }

        $shortId = Str::upper(substr(str_replace('-', '', (string) $c->id), -8));
        $payment = DB::transaction(fn () => Payment::create([
            'collaboration_id' => $c->id,
            'order_id' => 'SK-'.$shortId.'-'.now()->format('ymdHis').'-'.Str::upper(Str::random(3)),
            'invoice_no' => 'INV-'.now()->format('Y').'-'.$shortId.'-'.Str::upper(Str::random(3)),
            'amount' => $c->amount, 'platform_fee' => $c->platform_fee, 'talent_net' => $c->talent_net,
            'gross_amount' => $c->amount, 'status' => PaymentStatus::Pending,
        ]));

        $payment->forceFill(['snap_token' => $this->snap->createToken([
            'transaction_details' => ['order_id' => $payment->order_id, 'gross_amount' => (int) $payment->gross_amount],
            'item_details' => [['id' => 'C'.$c->id, 'price' => (int) $payment->gross_amount, 'quantity' => 1, 'name' => Str::limit($c->project->title, 50, '')]],
            'customer_details' => ['first_name' => Str::limit($umkm->name, 40, ''), 'email' => $umkm->email],
        ])])->save();

        ActivityLog::record('payment.created', $payment, $umkm->id, null, PaymentStatus::Pending->value);

        return $payment;
    }

    public static function signature(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
    }

    /**
     * Proses notifikasi Midtrans. WAJIB signature valid; idempotent; tidak pernah mempercayai redirect browser.
     * @return string hasil: invalid_signature | not_found | amount_mismatch | ignored | processed
     */
    public function handleNotification(array $p): string
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $given = (string) ($p['signature_key'] ?? '');
        $expected = self::signature((string) ($p['order_id'] ?? ''), (string) ($p['status_code'] ?? ''), (string) ($p['gross_amount'] ?? ''), $serverKey);

        if ($serverKey === '' || ! hash_equals($expected, $given)) {
            return 'invalid_signature';
        }

        return DB::transaction(function () use ($p) {
            $payment = Payment::where('order_id', $p['order_id'])->lockForUpdate()->first();
            if (! $payment) {
                return 'not_found';
            }
            if ((int) round((float) $p['gross_amount']) !== (int) $payment->gross_amount) {
                return 'amount_mismatch';
            }

            $tx = $p['transaction_status'] ?? '';
            $fraud = $p['fraud_status'] ?? 'accept';
            $target = match (true) {
                $tx === 'settlement', ($tx === 'capture' && $fraud === 'accept') => PaymentStatus::Paid,
                $tx === 'pending' => PaymentStatus::Pending,
                $tx === 'deny' => PaymentStatus::Failed,
                $tx === 'cancel' => PaymentStatus::Cancelled,
                $tx === 'expire' => PaymentStatus::Expired,
                in_array($tx, ['refund', 'partial_refund'], true) => PaymentStatus::Refunded,
                default => null,
            };

            $payment->forceFill([
                'midtrans_txn_id' => $p['transaction_id'] ?? $payment->midtrans_txn_id,
                'payment_type' => $p['payment_type'] ?? $payment->payment_type,
                'raw_notification' => $p,
            ]);

            if ($target === null || $target === $payment->status || ! $payment->status->canTransitionTo($target)) {
                $payment->save();

                return 'ignored'; // duplikat atau urutan mundur: aman diabaikan
            }

            $from = $payment->status;
            $payment->status = $target;
            if ($target === PaymentStatus::Paid) {
                $payment->paid_at = now();
            }
            $payment->save();
            ActivityLog::record('payment.'.$target->value, $payment, null, $from->value, $target->value);

            if ($target === PaymentStatus::Paid) {
                $c = $payment->collaboration()->lockForUpdate()->first();
                if ($c->status === CollaborationStatus::AwaitingPayment) {
                    $this->collabs->move($c, CollaborationStatus::Active, null, [], ['payment_id' => $payment->id]);
                    $c->talentProfile->user->notify(new AppNotification('Pembayaran diterima', 'Pekerjaan "'.$c->project->title.'" bisa mulai dikerjakan.', route('talent.jobs.show', $c), 'circle-check'));
                    $c->project->umkmProfile->user->notify(new AppNotification('Pembayaran berhasil', 'Pembayaran '.rupiah($payment->gross_amount).' diterima. Dana ditahan sampai hasil Anda terima.', route('umkm.collaborations.show', $c), 'wallet'));
                }
            }

            return 'processed';
        });
    }

    /** Refund manual oleh admin: hanya bila pembayaran lunas dan kolaborasi belum selesai. */
    public function refund(Payment $payment, User $admin, string $note, ?string $ref = null, ?UploadedFile $proof = null): void
    {
        if ($payment->status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['payment' => 'Hanya pembayaran lunas yang bisa direfund.']);
        }
        $c = $payment->collaboration;
        if ($c->status === CollaborationStatus::Completed) {
            throw ValidationException::withMessages(['payment' => 'Kolaborasi sudah selesai dan dana dicairkan.']);
        }
        $c->loadMissing('project.umkmProfile.user');
        $proofPath = $proof?->store('refund-proofs', 'local');
        DB::transaction(function () use ($payment, $admin, $note, $ref, $proofPath, $c) {
            $payment->forceFill(['status' => PaymentStatus::Refunded])->save();
            ActivityLog::record('payment.refunded', $payment, $admin->id, PaymentStatus::Paid->value, PaymentStatus::Refunded->value, array_filter([
                'note' => $note,
                'ref' => $ref ?: null,
                'proof_path' => $proofPath,
            ], fn ($v) => $v !== null && $v !== ''));
            $this->collabs->releaseSlot($c, 'Pembayaran dikembalikan oleh admin: '.$note, $admin, true);
        });

        $this->lastMailError = PaymentProofNotification::sendSafely(
            $c->project?->umkmProfile?->user,
            new PaymentProofNotification(
                'refund',
                (string) ($c->project?->title ?? 'Proyek SambungKarya'),
                (int) $payment->gross_amount,
                $proofPath,
                $note,
                $payment->invoice_no,
                route('umkm.collaborations.show', $c),
            )
        );
    }
}
