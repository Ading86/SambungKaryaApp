<?php

namespace Database\Seeders;

use App\Models\BusinessType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BusinessTypeSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Kuliner & F&B', 'utensils'],
            ['Fashion & Apparel', 'shirt'],
            ['Kecantikan & Gaya Hidup', 'flower-2'],
            ['Kerajinan & Handmade', 'gift'],
            ['Pertanian & Agribisnis', 'sprout'],
            ['Furnitur & Interior', 'armchair'],
            ['Jasa & Profesional', 'briefcase'],
            ['Lainnya', 'ellipsis'],
        ];

        foreach ($rows as [$name, $icon]) {
            BusinessType::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon]);
        }
    }
}
