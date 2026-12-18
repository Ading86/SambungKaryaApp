<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\PayoutStatus;
use App\Enums\ProjectStatus;
use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Payout;
use App\Services\CollaborationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class CollaborationFlowTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void { parent::setUp(); $this->seedBasics(); Storage::fake('local'); }

    private function activeCollab(): array
    {
        $umkm = $this->makeUmkm();
        $project = $this->makeProject($umkm, ['talent_needed' => 1]);
        $talent = $this->makeTalent();
        $app = Application::create(['project_id' => $project->id, 'talent_profile_id' => $talent->id, 'message' => 'x', 'status' => ApplicationStatus::Submitted]);
        $this->actingAs($umkm->user)->post(route('umkm.applications.accept', $app));
        $c = Collaboration::first();
        app(CollaborationService::class)->move($c, CollaborationStatus::Active);

        return [$umkm, $talent, $c->fresh(), $project->fresh()];
    }

    public function test_slot_penuh_memulai_proyek(): void
    {
        [, , , $project] = $this->activeCollab();
        $this->assertSame(ProjectStatus::InProgress, $project->status);
    }

    public function test_transisi_status_tidak_valid_ditolak(): void
    {
        [, , $c] = $this->activeCollab();
        $this->expectException(ValidationException::class);
        app(CollaborationService::class)->move($c, CollaborationStatus::Completed); // active -> completed tidak boleh
    }

    public function test_alur_kirim_revisi_selesai_dan_payout(): void
    {
        [$umkm, $talent, $c] = $this->activeCollab();

        $this->actingAs($talent->user)->post(route('talent.jobs.submit', $c), ['link_url' => 'https://drive.google.com/x', 'note' => 'ok'])->assertSessionDoesntHaveErrors();
        $this->assertSame(CollaborationStatus::Submitted, $c->fresh()->status);

        $this->actingAs($umkm->user)->post(route('umkm.collaborations.revision', $c), ['note' => 'Tolong warna lebih cerah ya.'])->assertSessionDoesntHaveErrors();
        $this->assertSame(CollaborationStatus::RevisionRequested, $c->fresh()->status);

        $this->actingAs($talent->user)->post(route('talent.jobs.submit', $c), ['file' => UploadedFile::fake()->create('hasil.zip', 100, 'application/zip')])->assertSessionDoesntHaveErrors();

        $this->actingAs($umkm->user)->post(route('umkm.collaborations.complete', $c))->assertSessionHas('success');
        $this->assertSame(CollaborationStatus::Completed, $c->fresh()->status);
        $payout = Payout::first();
        $this->assertSame(190000, (int) $payout->amount);
        $this->assertSame(PayoutStatus::Queued, $payout->status);
        $this->assertSame(ProjectStatus::Completed, $c->project->fresh()->status);
    }

    public function test_batas_revisi_maksimal_2(): void
    {
        [$umkm, $talent, $c] = $this->activeCollab();
        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($talent->user)->post(route('talent.jobs.submit', $c), ['link_url' => 'https://x.test/'.$i]);
            $this->actingAs($umkm->user)->post(route('umkm.collaborations.revision', $c), ['note' => 'Revisi nomor '.$i.' tolong ya.']);
        }
        $this->actingAs($talent->user)->post(route('talent.jobs.submit', $c), ['link_url' => 'https://x.test/3']);
        $this->actingAs($umkm->user)->post(route('umkm.collaborations.revision', $c), ['note' => 'Revisi ketiga tolong ya.'])->assertSessionHasErrors('note');
        $this->assertSame(2, $c->fresh()->revision_count);
    }

    public function test_laporan_masalah_menahan_konfirmasi(): void
    {
        [$umkm, $talent, $c] = $this->activeCollab();
        $this->actingAs($talent->user)->post(route('talent.jobs.submit', $c), ['link_url' => 'https://x.test/1']);
        $this->actingAs($umkm->user)->post(route('collaborations.report', $c), ['reason' => 'Hasil tidak sesuai']);
        $this->actingAs($umkm->user)->post(route('umkm.collaborations.complete', $c))->assertSessionHas('error');
        $this->assertSame(CollaborationStatus::Submitted, $c->fresh()->status);
    }

    public function test_lepas_slot_bila_tidak_dibayar(): void
    {
        $umkm = $this->makeUmkm();
        $project = $this->makeProject($umkm);
        $talent = $this->makeTalent();
        $app = Application::create(['project_id' => $project->id, 'talent_profile_id' => $talent->id, 'message' => 'x', 'status' => ApplicationStatus::Submitted]);
        $this->actingAs($umkm->user)->post(route('umkm.applications.accept', $app));
        $c = Collaboration::first();
        $c->forceFill(['payment_due_at' => now()->subHour()])->save();

        $this->artisan('collaborations:release-unpaid')->assertSuccessful();
        $this->assertSame(CollaborationStatus::Cancelled, $c->fresh()->status);
        $this->assertSame(ApplicationStatus::Shortlisted, $app->fresh()->status);
        $this->assertSame(0, (int) $project->fresh()->accepted_count);
    }
}
