<?php

namespace Tests\Concerns;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use Database\Seeders\BusinessTypeSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RegionSeeder;
use Database\Seeders\SettingSeeder;

trait SeedsBasics
{
    protected function seedBasics(): void
    {
        $this->seed([SettingSeeder::class, RegionSeeder::class, CategorySeeder::class, BusinessTypeSeeder::class]);
        \Illuminate\Support\Facades\Cache::flush();
    }

    protected function makeUmkm(array $user = []): UmkmProfile
    {
        $u = User::factory()->umkm()->create($user);

        return UmkmProfile::factory()->create(['user_id' => $u->id, 'region_id' => Region::where('slug', 'kota-bogor')->value('id')]);
    }

    protected function makeTalent(?string $categorySlug = 'desain-grafis', bool $withPortfolio = true, array $user = []): TalentProfile
    {
        $u = User::factory()->talent()->create($user);
        $t = TalentProfile::factory()->create([
            'user_id' => $u->id, 'category_id' => Category::where('slug', $categorySlug)->value('id'),
            'region_id' => Region::where('slug', 'kota-depok')->value('id'), 'bio' => 'Bio singkat yang cukup panjang untuk uji.',
        ]);
        if ($withPortfolio) {
            $t->portfolioItems()->create(['title' => 'Karya uji', 'category_id' => $t->category_id, 'sort_order' => 1]);
        }

        return $t;
    }

    protected function makeProject(UmkmProfile $umkm, array $attrs = []): Project
    {
        $p = Project::factory()->create(array_merge([
            'umkm_profile_id' => $umkm->id, 'category_id' => Category::where('slug', 'desain-grafis')->value('id'),
            'region_id' => $umkm->region_id, 'budget_per_talent' => 200000, 'talent_needed' => 2,
        ], $attrs));

        return $p;
    }

    protected function admin(): User
    {
        $u = new User(['name' => 'Admin', 'email' => 'a@test.test', 'password' => 'password']);
        $u->forceFill(['role' => UserRole::SuperAdmin, 'status' => UserStatus::Verified, 'email_verified_at' => now()])->save();

        return $u;
    }
}
