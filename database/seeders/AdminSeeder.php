<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /** Super Admin hanya dibuat dengan kredensial yang dikonfigurasi secara eksplisit. */
    public function run(): void
    {
        $email = trim((string) config('admin.seed.email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SEED_ADMIN_EMAIL must contain a valid email address.');
        }

        $existing = User::where('email', $email)->first();
        if ($existing) {
            if ($existing->role !== UserRole::SuperAdmin) {
                throw new RuntimeException('SEED_ADMIN_EMAIL is already assigned to a non-admin account.');
            }

            return;
        }

        $password = config('admin.seed.password');
        if (! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Set SEED_ADMIN_PASSWORD to a unique password of at least 16 characters before seeding.');
        }

        $admin = new User(['email' => $email]);
        $admin->forceFill([
            'name' => 'Admin Raka',
            'password' => Hash::make($password),
            'role' => UserRole::SuperAdmin,
            'status' => UserStatus::Verified,
            'email_verified_at' => now(),
        ])->save();
    }
}
