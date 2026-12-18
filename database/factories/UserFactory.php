<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Umkm,
            'status' => UserStatus::Verified,
            'remember_token' => \Illuminate\Support\Str::random(10),
        ];
    }

    public function admin(): static { return $this->state(['role' => UserRole::SuperAdmin]); }
    public function umkm(): static { return $this->state(['role' => UserRole::Umkm]); }
    public function talent(): static { return $this->state(['role' => UserRole::Talent]); }
    public function pending(): static { return $this->state(['status' => UserStatus::Pending]); }
    public function unverifiedEmail(): static { return $this->state(['email_verified_at' => null]); }
}
