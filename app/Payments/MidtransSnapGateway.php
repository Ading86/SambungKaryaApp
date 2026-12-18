<?php

namespace App\Payments;

use App\Contracts\SnapGateway;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransSnapGateway implements SnapGateway
{
    public function __construct()
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createToken(array $params): string
    {
        return Snap::getSnapToken($params);
    }
}
