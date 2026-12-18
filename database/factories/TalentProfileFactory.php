<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Region;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TalentProfileFactory extends Factory
{
    protected $model = TalentProfile::class;

    public function definition(): array
    {
        $name = fake('id_ID')->name();

        return [
            'user_id' => User::factory()->talent(),
            'username' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'display_name' => $name,
            'tagline' => fake('id_ID')->sentence(6),
            'bio' => fake('id_ID')->sentence(24),
            'category_id' => Category::inRandomOrder()->value('id'),
            'region_id' => Region::active()->inRandomOrder()->value('id'),
            'phone' => '08'.fake()->numerify('##########'),
            'skills' => ['Canva', 'Adobe Premiere', 'CapCut'],
            'experience_years' => fake()->numberBetween(1, 8),
            'availability' => 'open',
            'social_links' => ['instagram' => 'https://instagram.com/'.fake()->userName()],
            'onboarded_at' => now(),
        ];
    }
}
