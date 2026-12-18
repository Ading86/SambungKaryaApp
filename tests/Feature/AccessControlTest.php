<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Collaboration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void { parent::setUp(); $this->seedBasics(); }

    public function test_lintas_role_dilarang(): void
    {
        $umkm = $this->makeUmkm();
        $talent = $this->makeTalent();
        $this->actingAs($talent->user)->get(route('umkm.dashboard'))->assertForbidden();
        $this->actingAs($talent->user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($umkm->user)->get(route('talent.explore'))->assertForbidden();
        $this->actingAs($umkm->user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_umkm_lain_tidak_bisa_membuka_atau_mengubah_proyek_orang_lain(): void
    {
        $a = $this->makeUmkm();
        $b = $this->makeUmkm();
        $project = $this->makeProject($a);
        $this->actingAs($b->user)->get(route('umkm.projects.show', $project))->assertForbidden();
        $this->actingAs($b->user)->get(route('umkm.projects.edit', $project))->assertForbidden();
        $this->actingAs($b->user)->delete(route('umkm.projects.destroy', $project))->assertForbidden();
        $this->actingAs($b->user)->get(route('umkm.projects.applicants', $project))->assertForbidden();
    }

    public function test_hanya_pemilik_proyek_boleh_memilih_pelamar(): void
    {
        $a = $this->makeUmkm();
        $b = $this->makeUmkm();
        $project = $this->makeProject($a);
        $talent = $this->makeTalent();
        $app = Application::create(['project_id' => $project->id, 'talent_profile_id' => $talent->id, 'message' => 'x', 'status' => ApplicationStatus::Submitted]);

        $this->actingAs($b->user)->post(route('umkm.applications.accept', $app))->assertForbidden();
        $this->actingAs($a->user)->post(route('umkm.applications.accept', $app))->assertRedirect();
        $this->assertSame(1, Collaboration::count());
        $c = Collaboration::first();
        $this->assertSame(200000, (int) $c->amount);
        $this->assertSame(10000, (int) $c->platform_fee);
        $this->assertSame(190000, (int) $c->talent_net);
    }

    public function test_talenta_lain_tidak_bisa_membuka_pekerjaan_orang_lain(): void
    {
        $umkm = $this->makeUmkm();
        $project = $this->makeProject($umkm);
        $t1 = $this->makeTalent();
        $t2 = $this->makeTalent();
        $app = Application::create(['project_id' => $project->id, 'talent_profile_id' => $t1->id, 'message' => 'x', 'status' => ApplicationStatus::Submitted]);
        $this->actingAs($umkm->user)->post(route('umkm.applications.accept', $app));
        $collab = Collaboration::first();

        $this->actingAs($t1->user)->get(route('talent.jobs.show', $collab))->assertOk();
        $this->actingAs($t2->user)->get(route('talent.jobs.show', $collab))->assertForbidden();
    }

    public function test_item_portofolio_milik_orang_lain_tidak_bisa_dihapus(): void
    {
        $t1 = $this->makeTalent();
        $t2 = $this->makeTalent();
        $item = $t1->portfolioItems()->first();
        $this->actingAs($t2->user)->delete(route('talent.portfolio.destroy', $item))->assertForbidden();
    }
}
