<?php

namespace Database\Factories;

use App\Models\BusinessType;
use App\Models\Region;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UmkmProfileFactory extends Factory
{
    protected $model = UmkmProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->umkm(),
            'business_name' => fake('id_ID')->company(),
            'business_type_id' => BusinessType::inRandomOrder()->value('id'),
            'region_id' => Region::umkmArea()->inRandomOrder()->value('id'),
            'description' => fake('id_ID')->sentence(14),
            'phone' => '08'.fake()->unique()->numerify('##########'),
            'address' => fake('id_ID')->streetAddress(),
            'latitude' => fake()->latitude(-6.68, -6.52),
            'longitude' => fake()->longitude(106.72, 106.88),
            'store_photo_path' => 'store-photos/sample.jpg',
        ];
    }
}
