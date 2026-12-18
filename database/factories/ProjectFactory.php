<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\WorkMode;
use App\Models\Category;
use App\Models\Project;
use App\Models\UmkmProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $title = fake('id_ID')->sentence(4);

        return [
            'umkm_profile_id' => UmkmProfile::factory(),
            'category_id' => Category::inRandomOrder()->value('id'),
            'region_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'description' => fake('id_ID')->paragraph(3),
            'expected_output' => fake('id_ID')->sentence(10),
            'talent_needed' => fake()->numberBetween(1, 3),
            'budget_per_talent' => fake()->numberBetween(10, 100) * 10000,
            'work_mode' => WorkMode::Remote,
            'apply_until' => now()->addDays(14),
            'deadline' => now()->addDays(30),
            'status' => ProjectStatus::Published,
            'published_at' => now(),
        ];
    }

    public function draft(): static { return $this->state(['status' => ProjectStatus::Draft, 'published_at' => null]); }
}
