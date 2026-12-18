<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_fee_dipotong_dari_talenta_sesuai_contoh(): void
    {
        $s = Money::split(200000, 5);
        $this->assertSame(10000, $s['fee']);
        $this->assertSame(190000, $s['net']);
        $this->assertSame(200000, $s['amount']);
    }

    public function test_pembulatan_ke_rupiah(): void
    {
        $s = Money::split(50005, 5); // 2500.25 -> 2500
        $this->assertSame(2500, $s['fee']);
        $this->assertSame(47505, $s['net']);
        $this->assertSame(50005, $s['fee'] + $s['net']);
    }

    public function test_format_rupiah(): void
    {
        $this->assertSame('Rp1.250.000', Money::format(1250000));
        $this->assertSame('Rp1,5 jt', Money::short(1500000));
        $this->assertSame('Rp75 rb', Money::short(75000));
    }
}
