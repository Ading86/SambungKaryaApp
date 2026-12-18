<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class UmkmUiTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    public function test_semua_halaman_umkm_render_bersih_dengan_satu_menu_aktif_dan_ikon_berukuran(): void
    {
        $verifiedUmkm = $this->makeUmkm(['status' => UserStatus::Verified]);

        $routes = [
            'umkm.dashboard',
            'umkm.projects.index',
            'umkm.projects.create',
            'umkm.applicants.index',
            'umkm.collaborations.index',
            'umkm.payments.index',
            'umkm.profile',
        ];

        foreach ($routes as $name) {
            $html = $this->actingAs($verifiedUmkm->user)
                ->get(route($name))
                ->assertOk()
                ->getContent();

            // Pastikan hanya tepat 1 item sidebar bertanda aria-current="page"
            $this->assertSame(
                1,
                substr_count($html, 'aria-current="page"'),
                "Route {$name} seharusnya hanya memiliki 1 menu sidebar aktif."
            );

            // Pastikan tidak ada SVG ikon Lucide yang kehilangan kelas ukuran (size- / w- / h-)
            preg_match_all('/<svg\b[^>]*>/', $html, $matches);
            foreach ($matches[0] as $svgTag) {
                $this->assertMatchesRegularExpression(
                    '/\b(size-|w-|h-)/',
                    $svgTag,
                    "Ditemukan SVG tanpa kelas ukuran di route {$name}: {$svgTag}"
                );
            }
        }
    }

    public function test_umkm_belum_disetujui_atau_ditolak_diarahkan_ke_profil_bisnis(): void
    {
        $pendingUmkm = $this->makeUmkm(['status' => UserStatus::Pending]);

        foreach (['umkm.dashboard', 'umkm.projects.index', 'umkm.projects.create', 'umkm.applicants.index', 'umkm.collaborations.index', 'umkm.payments.index'] as $blocked) {
            $this->actingAs($pendingUmkm->user)
                ->get(route($blocked))
                ->assertRedirect(route('umkm.profile'));
        }

        $html = $this->actingAs($pendingUmkm->user)
            ->get(route('umkm.profile'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    }
}
