<?php

namespace App\Contracts;

interface SnapGateway
{
    /** @param array<string,mixed> $params parameter transaksi Midtrans Snap. */
    public function createToken(array $params): string;
}
