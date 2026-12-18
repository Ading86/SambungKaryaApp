<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    public function test_hanya_super_admin_yang_dapat_mengakses_audit_trail(): void
    {
        $umkm = $this->makeUmkm();
        $talent = $this->makeTalent();

        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));
        $this->actingAs($umkm->user)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($talent->user)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($umkm->user)->get(route('admin.audit.export'))->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('Audit Trail');
    }

    public function test_aksi_admin_tercatat_dan_dapat_difilter_serta_diekspor(): void
    {
        $admin = $this->admin();
        $pending = $this->makeUmkm(['status' => UserStatus::Pending]);

        // 1. Verifikasi akun
        $this->actingAs($admin)->post(route('admin.users.approve', $pending->user))->assertRedirect();

        // 2. Tambah wilayah
        $this->actingAs($admin)->post(route('admin.regions.store'), [
            'name' => 'Kota Cimahi',
            'type' => 'kota',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.verified',
            'from_status' => 'pending',
            'to_status' => 'verified',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $admin->id,
            'action' => 'region.created',
        ]);

        // Filter modul akun -> tampil user.verified, tidak tampil region.created
        $this->actingAs($admin)
            ->get(route('admin.audit.index', ['modul' => 'akun']))
            ->assertOk()
            ->assertSee('user.verified')
            ->assertDontSee('region.created');

        // Filter pencarian
        $this->actingAs($admin)
            ->get(route('admin.audit.index', ['q' => 'Cimahi']))
            ->assertOk()
            ->assertSee('region.created');

        // Ekspor CSV
        $response = $this->actingAs($admin)->get(route('admin.audit.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('user.verified', $csv);
        $this->assertStringContainsString('region.created', $csv);
    }
}
