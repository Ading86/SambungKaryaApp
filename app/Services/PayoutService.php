<?php

namespace App\Services;

use App\Contracts\PayoutGateway;
use App\Enums\PayoutStatus;
use App\Models\ActivityLog;
use App\Models\Collaboration;
use App\Models\Payout;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class PayoutService
{
    public function __construct(private PayoutGateway $gateway) {}

    /** Payout = talent_net yang dibekukan saat kolaborasi dibuat (anggaran dikurangi fee). */
    public function createFor(Collaboration $c): Payout
    {
        $payout = Payout::firstOrCreate(['collaboration_id' => $c->id], [
            'talent_profile_id' => $c->talent_profile_id,
            'bank_account_id' => $c->talentProfile->defaultBankAccount()->value('id'),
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

    public function markTransferred(Payout $payout, User $admin, ?UploadedFile $proof, ?string $ref): Payout
    {
        if (! $payout->status->canTransitionTo(PayoutStatus::Transferred)) {
            throw ValidationException::withMessages(['payout' => 'Payout ini sudah diproses.']);
        }
        $from = $payout->status;
        $payout->forceFill([
            'status' => PayoutStatus::Transferred, 'processed_by' => $admin->id, 'processed_at' => now(), 'gateway_ref' => $ref,
            'proof_path' => $proof?->store('payout-proofs', 'local'),
        ])->save();
        ActivityLog::record('payout.transferred', $payout, $admin->id, $from->value, PayoutStatus::Transferred->value);

        $payout->talentProfile->user->notify(new AppNotification(
            'Dana dicairkan', rupiah($payout->amount).' sudah ditransfer ke rekening Anda.', route('talent.earnings'), 'wallet'));

        return $payout;
    }
}
