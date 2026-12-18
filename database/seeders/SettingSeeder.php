<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['platform_fee_percent', '5', 'int'],
            ['auto_confirm_days', '3', 'int'],
            ['require_verification', '1', 'bool'],
            ['max_revisions', '2', 'int'],
            ['payment_due_hours', '48', 'int'],
            ['min_budget_per_talent', '50000', 'int'],
            ['max_budget_per_talent', '1000000', 'int'],
            ['budget_step', '5000', 'int'],
        ];

        foreach ($rows as [$key, $value, $type]) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
        }
    }
}
