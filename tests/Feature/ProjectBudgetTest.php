<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class ProjectBudgetTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    private function payload(array $o = []): array
    {
        return array_merge([
            'action' => 'draft', 'category_id' => Category::first()->id, 'title' => 'Desain logo kopi', 'description' => str_repeat('Kebutuhan desain logo. ', 3),
            'expected_output' => 'File PNG dan PDF', 'work_mode' => 'remote', 'region_id' => Region::where('slug', 'kota-bogor')->value('id'),
            'apply_until' => now()->addDays(7)->toDateString(), 'deadline' => now()->addDays(20)->toDateString(),
            'talent_needed' => 3, 'budget_per_talent' => 150000,
        ], $o);
    }

    protected function setUp(): void { parent::setUp(); $this->seedBasics(); }

    public function test_total_dihitung_server(): void
    {
        $umkm = $this->makeUmkm();
        $this->actingAs($umkm->user)->post(route('umkm.projects.store'), $this->payload())->assertRedirect();
        $p = Project::first();
        $this->assertSame(450000, $p->total_budget);
    }

    public function test_anggaran_harus_kelipatan_dan_dalam_rentang(): void
    {
        $u = $this->makeUmkm()->user;
        $this->actingAs($u)->post(route('umkm.projects.store'), $this->payload(['budget_per_talent' => 123456]))->assertSessionHasErrors('budget_per_talent');
        $this->actingAs($u)->post(route('umkm.projects.store'), $this->payload(['budget_per_talent' => 10000]))->assertSessionHasErrors('budget_per_talent');
        $this->actingAs($u)->post(route('umkm.projects.store'), $this->payload(['budget_per_talent' => 2000000]))->assertSessionHasErrors('budget_per_talent');
        $this->assertSame(0, Project::count());
    }

    public function test_wilayah_proyek_hanya_kota_atau_kab_bogor(): void
    {
        $u = $this->makeUmkm()->user;
        $this->actingAs($u)->post(route('umkm.projects.store'), $this->payload(['region_id' => Region::where('slug', 'dki-jakarta')->value('id')]))->assertSessionHasErrors('region_id');
    }

    public function test_anggaran_terkunci_setelah_ada_talenta_diterima(): void
    {
        $umkm = $this->makeUmkm();
        $project = $this->makeProject($umkm, ['accepted_count' => 1]);
        $this->actingAs($umkm->user)->put(route('umkm.projects.update', $project), $this->payload(['budget_per_talent' => 500000, 'talent_needed' => 5, 'action' => 'draft']))->assertRedirect();
        $project->refresh();
        $this->assertSame(200000, (int) $project->budget_per_talent);
        $this->assertSame(2, (int) $project->talent_needed);
    }

    public function test_buat_dan_langsung_terbitkan_proyek_berhasil(): void
    {
        $umkm = $this->makeUmkm();
        $this->actingAs($umkm->user)
            ->post(route('umkm.projects.store'), $this->payload(['action' => 'publish']))
            ->assertRedirect();

        $project = Project::firstOrFail();
        $this->assertSame(\App\Enums\ProjectStatus::Published, $project->status);
        $this->assertNotNull($project->published_at);
    }
}
