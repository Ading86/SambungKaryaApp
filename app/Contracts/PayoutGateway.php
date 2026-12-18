<?php

namespace App\Contracts;

use App\Models\Payout;

/** Antarmuka pencairan dana ke talenta. Implementasi: Manual (default) atau Midtrans Iris (bila akses tersedia). */
interface PayoutGateway
{
    /** Kembalikan true bila dana sudah terkirim otomatis; false bila perlu diproses manual oleh admin. */
    public function dispatch(Payout $payout): bool;

    public function name(): string;
}
