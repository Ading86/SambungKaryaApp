<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class ApplicationRulesTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void { parent::setUp(); $this->seedBasics(); }

    private function apply($talent, $project, array $o = [])
    {
        return $this->actingAs($talent->user)->post(route('talent.projects.apply', $project->slug), array_merge([
            'message' => 'Halo, saya tertarik dan punya pengalaman membantu UMKM kuliner selama tiga tahun.',
            'portfolio_item_ids' => $talent->portfolioItems()->pluck('id')->all(),
        ], $o));
    }

    public function test_lamaran_berhasil_tanpa_harga_dan_ganda_ditolak(): void
    {
        $project = $this->makeProject($this->makeUmkm());
        $talent = $this->makeTalent();

        $this->apply($talent, $project, ['price' => 1])->assertSessionDoesntHaveErrors();
        $this->assertSame(1, Application::count());
        $this->assertArrayNotHasKey('price', Application::first()->getAttributes());

        $this->apply($talent, $project)->assertSessionHasErrors('profile');
        $this->assertSame(1, Application::count());
    }

    public function test_hanya_kategori_sendiri(): void
    {
        $project = $this->makeProject($this->makeUmkm());
        $this->apply($this->makeTalent('video-editor'), $project)->assertSessionHasErrors('profile');
        $this->assertSame(0, Application::count());
    }

    public function test_profil_belum_lengkap_tidak_bisa_melamar(): void
    {
        $project = $this->makeProject($this->makeUmkm());
        $talent = $this->makeTalent('desain-grafis', false); // tanpa portofolio
        $this->apply($talent, $project, ['portfolio_item_ids' => [Str::uuid()->toString()]])->assertSessionHasErrors('profile');
    }

    public function test_butuh_verifikasi_bila_diwajibkan(): void
    {
        $project = $this->makeProject($this->makeUmkm());
        $talent = $this->makeTalent('desain-grafis', true, ['status' => 'pending']);
        $this->apply($talent, $project)->assertRedirect()->assertSessionHas('warning')->assertSessionDoesntHaveErrors();
        $this->assertSame(0, Application::count());

        Setting::put('require_verification', false);
        $this->apply($talent, $project)->assertSessionDoesntHaveErrors();
        $this->assertSame(ApplicationStatus::Submitted, Application::first()->status);
    }
}
