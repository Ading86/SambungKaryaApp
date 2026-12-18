<?php

namespace App\Services;

use App\Contracts\PayoutGateway;
use App\Enums\PayoutStatus;
use App\Models\ActivityLog;
use App\Models\Collaboration;
use App\Models\Payout;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\PaymentProofNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class PayoutService
{
    public ?string $lastMailError = null;

    public function __construct(private PayoutGateway $gateway) {}

    /** Payout = talent_net yang dibekukan saat kolaborasi dibuat (anggaran dikurangi fee). */
    public function createFor(Collaboration $c): Payout
    {
        $bankId = $c->talentProfile->defaultBankAccount()->value('id')
            ?? $c->talentProfile->bankAccounts()->latest()->value('id');

        $payout = Payout::firstOrCreate(['collaboration_id' => $c->id], [
            'talent_profile_id' => $c->talent_profile_id,
            'bank_account_id' => $bankId,
            'amount' => $c->talent_net,
            'status' => PayoutStatus::Queued,
        ]);

        if ($payout->wasRecentlyCreated) {
            ActivityLog::record('payout.queued', $payout, null, null, PayoutStatus::Queued->value, ['amount' => $payout->amount]);
            if ($this->gateway->dispatch($payout)) {
                $payout->forceFill(['status' => PayoutStatus::Transferred, 'processed_at' => now(), 'gateway_ref' => $this->gateway->name()])->save();
            }
        }

        return $payout;
    }

    public function markTransferred(Payout $payout, User $admin, ?UploadedFile $proof, ?string $ref = null): Payout
    {
        if (! $payout->status->canTransitionTo(PayoutStatus::Transferred)) {
            throw ValidationException::withMessages(['payout' => 'Payout ini sudah diproses.']);
        }
        $payout->loadMissing(['talentProfile.user', 'talentProfile.defaultBankAccount', 'talentProfile.bankAccounts', 'bankAccount', 'collaboration.project', 'collaboration.payment']);
        $account = $payout->bankAccount ?? $payout->talentProfile->defaultBankAccount ?? $payout->talentProfile->bankAccounts->first();

        $from = $payout->status;
        $proofPath = $proof?->store('payout-proofs', 'local');
        $payout->forceFill([
            'bank_account_id' => $account?->id ?? $payout->bank_account_id,
            'status' => PayoutStatus::Transferred,
            'processed_by' => $admin->id,
            'processed_at' => now(),
            'gateway_ref' => $ref,
            'proof_path' => $proofPath,
        ])->save();
        ActivityLog::record('payout.transferred', $payout, $admin->id, $from->value, PayoutStatus::Transferred->value);

        $talentUser = $payout->talentProfile->user;
        $talentUser->notify(new AppNotification(
            'Dana dicairkan', rupiah($payout->amount).' sudah ditransfer ke rekening Anda.', route('talent.earnings'), 'wallet'));

        $accountNote = $account
            ? $account->provider.' · '.$account->account_name.' ('.$account->masked_number.')'
            : null;
        $this->lastMailError = PaymentProofNotification::sendSafely(
            $talentUser,
            new PaymentProofNotification(
                'payout',
                (string) ($payout->collaboration?->project?->title ?? 'Proyek SambungKarya'),
                (int) $payout->amount,
                $proofPath,
                $accountNote,
                $payout->collaboration?->payment?->invoice_no,
                route('talent.earnings'),
            )
        );

        return $payout;
    }
}
