<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seed_requires_an_explicit_password(): void
    {
        config([
            'admin.seed.email' => 'admin@sambungkarya.test',
            'admin.seed.password' => '',
        ]);

        try {
            app(AdminSeeder::class)->run();
            $this->fail('AdminSeeder must reject an empty password.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SEED_ADMIN_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@sambungkarya.test']);
    }

    public function test_admin_seed_creates_an_admin_with_the_configured_password(): void
    {
        $password = 'a unique long admin password';
        config([
            'admin.seed.email' => 'admin@sambungkarya.test',
            'admin.seed.password' => $password,
        ]);

        app(AdminSeeder::class)->run();

        $admin = User::where('email', 'admin@sambungkarya.test')->firstOrFail();
        $this->assertSame(UserRole::SuperAdmin, $admin->role);
        $this->assertSame(UserStatus::Verified, $admin->status);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_reseeding_does_not_change_an_existing_super_admin_password(): void
    {
        $originalPassword = Hash::make('original secure password');
        $admin = User::factory()->create(['email' => 'admin@sambungkarya.test', 'password' => $originalPassword]);
        $admin->forceFill(['role' => UserRole::SuperAdmin])->save();
        config([
            'admin.seed.email' => 'admin@sambungkarya.test',
            'admin.seed.password' => 'another secure password',
        ]);

        app(AdminSeeder::class)->run();

        $this->assertSame($originalPassword, $admin->fresh()->password);
    }

    public function test_admin_seed_does_not_promote_an_existing_non_admin_account(): void
    {
        $user = User::factory()->create(['email' => 'admin@sambungkarya.test']);
        $originalRole = $user->role;
        config([
            'admin.seed.email' => 'admin@sambungkarya.test',
            'admin.seed.password' => 'a unique long admin password',
        ]);

        try {
            app(AdminSeeder::class)->run();
            $this->fail('AdminSeeder must not promote an existing user.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('non-admin account', $exception->getMessage());
        }

        $this->assertSame($originalRole, $user->fresh()->role);
    }
}
