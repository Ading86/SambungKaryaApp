<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Urutan mengikuti dependensi tabel. */
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            RegionSeeder::class,
            CategorySeeder::class,
            BusinessTypeSeeder::class,
            AdminSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call(DemoSeeder::class);
        }
    }
}
