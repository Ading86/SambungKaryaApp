<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Kota Bogor', 'kota', true],
            ['Kabupaten Bogor', 'kabupaten', true],
            ['DKI Jakarta', 'kota', false],
            ['Kota Depok', 'kota', false],
            ['Kota Bekasi', 'kota', false],
            ['Kabupaten Bekasi', 'kabupaten', false],
            ['Kota Tangerang', 'kota', false],
            ['Kabupaten Tangerang', 'kabupaten', false],
            ['Kota Tangerang Selatan', 'kota', false],
        ];

        foreach ($rows as [$name, $type, $umkm]) {
            Region::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'type' => $type, 'is_umkm_area' => $umkm, 'is_active' => true]
            );
        }
    }
}
