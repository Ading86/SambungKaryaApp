<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** Hanya 3 kategori. Jangan tambah yang lain. */
    public function run(): void
    {
        $rows = [
            ['content-creator', 'Content Creator', 'Konten media sosial, kampanye, dan caption untuk usaha Anda.', 'video'],
            ['desain-grafis', 'Desain Grafis', 'Logo, kemasan, poster, dan tampilan visual usaha.', 'palette'],
            ['video-editor', 'Video Editor', 'Penyuntingan video promosi, reels, dan iklan.', 'clapperboard'],
        ];

        foreach ($rows as [$slug, $name, $desc, $icon]) {
            Category::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $desc, 'icon' => $icon, 'is_active' => true,
            ]);
        }
    }
}
