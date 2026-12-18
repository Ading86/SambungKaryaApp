<?php

namespace App\Payments;

use App\Contracts\PayoutGateway;
use App\Models\Payout;

/** Antrean manual: Super Admin menandai "sudah ditransfer" beserta bukti. */
class ManualPayoutGateway implements PayoutGateway
{
    public function dispatch(Payout $payout): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'manual';
    }
}
