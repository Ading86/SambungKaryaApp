<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Payout;
use App\Services\PaymentService;
use App\Services\PayoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FinanceController extends Controller
{
    /** Hitung item keuangan yang membutuhkan tindakan admin agar badge sidebar dan tab selalu sinkron. */
    public static function pendingCounts(): array
    {
        $payout = Payout::where('status', PayoutStatus::Queued->value)->count();
        $refund = self::refundReadyQuery()->count();
        $attention = self::refundAttentionQuery()->count();

        return [
            'payout' => $payout,
            'refund' => $refund,
            'attention' => $attention,
            'total' => $payout + $refund,
        ];
    }

    private static function refundReadyQuery(): Builder
    {
        return Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereHas('collaboration', fn (Builder $c) => $c->where('status', '!=', CollaborationStatus::Completed->value));
    }

    private static function refundAttentionQuery(): Builder
    {
        return self::applyRefundAttentionFilter(Payment::query());
    }

    private static function applyRefundAttentionFilter(Builder $q): Builder
    {
        return $q->where('status', PaymentStatus::Paid->value)
            ->whereHas('collaboration', function (Builder $c) {
                $c->where('status', '!=', CollaborationStatus::Completed->value)
                    ->where(function (Builder $sub) {
                        $sub->whereHas('issueReports', fn (Builder $r) => $r->whereIn('status', ['open', 'reviewing']))
                            ->orWhere(function (Builder $o) {
                                $o->whereIn('status', [
                                    CollaborationStatus::Active->value,
                                    CollaborationStatus::RevisionRequested->value,
                                ])->whereHas('project', fn (Builder $p) => $p->whereNotNull('deadline')->whereDate('deadline', '<', today()));
                            });
                    });
            });
    }

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['payout', 'transaksi', 'refund'], true)
            ? (string) $request->query('tab')
            : 'payout';

        $paid = Payment::where('status', PaymentStatus::Paid->value);
        $counts = self::pendingCounts();
        $rf = in_array($request->query('rf'), ['all', 'ready', 'attention', 'done'], true)
            ? (string) $request->query('rf')
            : 'all';

        $refunds = Payment::with([
            'collaboration.project.umkmProfile.user',
            'collaboration.talentProfile.user',
            'collaboration.issueReports' => fn ($q) => $q->whereIn('status', ['open', 'reviewing'])->latest(),
        ])
            ->where(function (Builder $q) use ($rf) {
                $eligible = fn (Builder $e) => $e
                    ->where('status', PaymentStatus::Paid->value)
                    ->whereHas('collaboration', fn (Builder $c) => $c->where('status', '!=', CollaborationStatus::Completed->value));

                if ($rf === 'attention') {
                    self::applyRefundAttentionFilter($q);
                } elseif ($rf === 'ready') {
                    $eligible($q);
                } elseif ($rf === 'done') {
                    $q->where('status', PaymentStatus::Refunded->value);
                } else {
                    $q->where('status', PaymentStatus::Refunded->value)->orWhere($eligible);
                }
            })
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PaymentStatus::Paid->value])
            ->orderByRaw("(SELECT COUNT(*) FROM issue_reports WHERE issue_reports.collaboration_id = payments.collaboration_id AND issue_reports.status IN ('open', 'reviewing')) DESC")
            ->latest()
            ->paginate(12, ['*'], 'r')
            ->withQueryString();

        $refundedIds = $refunds->getCollection()
            ->filter(fn (Payment $p) => $p->status === PaymentStatus::Refunded)
            ->pluck('id');

        $refundLogs = $refundedIds->isEmpty()
            ? collect()
            : ActivityLog::with('actor')
                ->where('action', 'payment.refunded')
                ->where('subject_type', Payment::class)
                ->whereIn('subject_id', $refundedIds)
                ->latest()
                ->get()
                ->unique('subject_id')
                ->keyBy('subject_id');

        return view('admin.finance.index', [
            'tab' => $tab,
            'rf' => $rf,
            'counts' => $counts,
            'payments' => Payment::with('collaboration.project.umkmProfile', 'collaboration.talentProfile')
                ->when(PaymentStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
                ->latest()->paginate(12, ['*'], 'p')->withQueryString(),
            'payouts' => Payout::with('talentProfile.user', 'talentProfile.defaultBankAccount', 'talentProfile.bankAccounts', 'bankAccount', 'collaboration.project')
                ->when(PayoutStatus::tryFrom((string) $request->query('pstatus')), fn ($q, $s) => $q->where('status', $s->value))
                ->orderByRaw("CASE status WHEN 'queued' THEN 0 WHEN 'processing' THEN 1 WHEN 'failed' THEN 2 WHEN 'transferred' THEN 3 ELSE 4 END")->latest()->paginate(12, ['*'], 'o')->withQueryString(),
            'refunds' => $refunds,
            'refundLogs' => $refundLogs,
            'totals' => [
                'gross' => (int) (clone $paid)->sum('gross_amount'), 'fee' => (int) (clone $paid)->sum('platform_fee'),
                'queued' => (int) Payout::where('status', PayoutStatus::Queued->value)->sum('amount'),
                'transferred' => (int) Payout::where('status', PayoutStatus::Transferred->value)->sum('amount'),
            ],
        ]);
    }

    public function transfer(Request $request, Payout $payout, PayoutService $service): RedirectResponse
    {
        try {
            $request->validate([
                'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ], [
                'proof.required' => 'Bukti transfer pembayaran wajib diunggah.',
            ], [
                'proof' => 'bukti transfer',
            ]);

            $service->markTransferred($payout, $request->user(), $request->file('proof'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', collect($e->errors())->flatten()->first());
        }

        if ($service->lastMailError) {
            return back()
                ->with('success', 'Payout ditandai sudah ditransfer.')
                ->with('warning', 'Bukti transfer gagal dikirim ke email talenta: '.$service->lastMailError);
        }

        return back()->with('success', 'Payout ditandai sudah ditransfer dan bukti pembayaran dikirim ke email talenta.');
    }

    public function proof(Payout $payout)
    {
        abort_unless($payout->proof_path && Storage::disk('local')->exists($payout->proof_path), 404);

        return Storage::disk('local')->download($payout->proof_path);
    }

    public function refund(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        try {
            $d = $request->validate([
                'note' => ['required', 'string', 'max:500'],
                'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ], [
                'proof.required' => 'Bukti transfer refund wajib diunggah.',
            ], [
                'note' => 'alasan refund',
                'proof' => 'bukti transfer refund',
            ]);

            $service->refund($payment, $request->user(), $d['note'], null, $request->file('proof'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', collect($e->errors())->flatten()->first());
        }

        if ($service->lastMailError) {
            return back()
                ->with('success', 'Refund berhasil diproses, dana dicatat telah dikembalikan ke UMKM dan slot proyek dilepas.')
                ->with('warning', 'Bukti refund gagal dikirim ke email UMKM: '.$service->lastMailError);
        }

        return back()->with('success', 'Refund berhasil diproses, dana dicatat telah dikembalikan ke UMKM, slot proyek dilepas, dan bukti dikirim ke email UMKM.');
    }

    public function refundProof(Payment $payment)
    {
        $log = ActivityLog::where('action', 'payment.refunded')
            ->where('subject_type', Payment::class)
            ->where('subject_id', $payment->id)
            ->latest()
            ->first();
        $path = $log?->meta['proof_path'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}
