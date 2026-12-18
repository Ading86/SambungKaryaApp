<?php

namespace App\Support;

/** Semua nominal adalah integer rupiah. */
final class Money
{
    public static function fee(int $amount, int $percent): int
    {
        return (int) round($amount * $percent / 100);
    }

    /** @return array{amount:int, fee:int, net:int, percent:int} */
    public static function split(int $amount, ?int $percent = null): array
    {
        $percent ??= \App\Models\Setting::int('platform_fee_percent', 5);
        $fee = self::fee($amount, $percent);

        return ['amount' => $amount, 'fee' => $fee, 'net' => $amount - $fee, 'percent' => $percent];
    }

    public static function format(int|float|null $value): string
    {
        return 'Rp'.number_format((int) $value, 0, ',', '.');
    }

    /** Ringkas: 1.500.000 -> "Rp1,5 jt"; 75.000 -> "Rp75 rb". */
    public static function short(int $value): string
    {
        if ($value >= 1_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($value / 1_000_000, 1, ',', ''), '0'), ',').' jt';
        }
        if ($value >= 1_000) {
            return 'Rp'.rtrim(rtrim(number_format($value / 1_000, 1, ',', ''), '0'), ',').' rb';
        }

        return 'Rp'.$value;
    }
}
