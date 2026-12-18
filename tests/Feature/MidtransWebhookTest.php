<?php

namespace Tests\Feature;

use App\Contracts\SnapGateway;
use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    private const KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        config(['services.midtrans.server_key' => self::KEY]);
        $this->app->bind(SnapGateway::class, fn () => new class implements SnapGateway {
            public function createToken(array $params): string { return 'tok-'.$params['transaction_details']['order_id']; }
        });
    }

    private function payment(): array
    {
        $umkm = $this->makeUmkm();
        $project = $this->makeProject($umkm);
        $talent = $this->makeTalent();
        $app = Application::create(['project_id' => $project->id, 'talent_profile_id' => $talent->id, 'message' => 'x', 'status' => ApplicationStatus::Submitted]);
        $this->actingAs($umkm->user)->post(route('umkm.applications.accept', $app));
        $collab = Collaboration::first();
        $this->actingAs($umkm->user)->get(route('umkm.payments.checkout', $collab))->assertOk();

        return [$collab, Payment::first()];
    }

    private function notif(Payment $p, string $status = 'settlement', ?string $gross = null, bool $validSig = true): array
    {
        $gross ??= number_format($p->gross_amount, 2, '.', '');
        $n = ['order_id' => $p->order_id, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => $status, 'payment_type' => 'qris', 'transaction_id' => 'tx-1', 'fraud_status' => 'accept'];
        $n['signature_key'] = $validSig ? PaymentService::signature($n['order_id'], $n['status_code'], $n['gross_amount'], self::KEY) : 'salah';

        return $n;
    }

    public function test_payment_simulation_route_is_not_registered_outside_explicit_local_mode(): void
    {
        $this->assertFalse(Route::has('umkm.payments.simulate'));
    }

    public function test_gross_sama_dengan_anggaran_tanpa_biaya_tambahan(): void
    {
        [, $p] = $this->payment();
        $this->assertSame(200000, (int) $p->gross_amount);
        $this->assertSame(10000, (int) $p->platform_fee);
        $this->assertSame(190000, (int) $p->talent_net);
    }

    public function test_signature_salah_ditolak_dan_tidak_mengubah_apa_pun(): void
    {
        [$c, $p] = $this->payment();
        $this->postJson('/webhooks/midtrans', $this->notif($p, 'settlement', null, false))->assertForbidden();
        $this->assertSame(PaymentStatus::Pending, $p->fresh()->status);
        $this->assertSame(CollaborationStatus::AwaitingPayment, $c->fresh()->status);
    }

    public function test_settlement_mengaktifkan_kolaborasi_dan_idempotent(): void
    {
        [$c, $p] = $this->payment();
        $n = $this->notif($p);
        $this->postJson('/webhooks/midtrans', $n)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $p->fresh()->status);
        $this->assertSame(CollaborationStatus::Active, $c->fresh()->status);
        $paidAt = $p->fresh()->paid_at;

        $this->postJson('/webhooks/midtrans', $n)->assertOk()->assertJsonPath('result', 'ignored'); // duplikat aman
        $this->assertSame($paidAt->timestamp, $p->fresh()->paid_at->timestamp);
        $this->assertSame(1, Payment::count());
    }

    public function test_nominal_tidak_cocok_ditolak(): void
    {
        [, $p] = $this->payment();
        $this->postJson('/webhooks/midtrans', $this->notif($p, 'settlement', '1000.00'))->assertStatus(422);
        $this->assertSame(PaymentStatus::Pending, $p->fresh()->status);
    }

    public function test_expire_tidak_mengaktifkan_dan_paid_tidak_turun(): void
    {
        [$c, $p] = $this->payment();
        $this->postJson('/webhooks/midtrans', $this->notif($p, 'expire'))->assertOk();
        $this->assertSame(PaymentStatus::Expired, $p->fresh()->status);
        $this->assertSame(CollaborationStatus::AwaitingPayment, $c->fresh()->status);
    }

    public function test_redirect_browser_bukan_bukti_bayar(): void
    {
        [$c, $p] = $this->payment();
        $this->actingAs($c->project->umkmProfile->user)->getJson(route('umkm.payments.status', $c))->assertJson(['paid' => false]);
    }
}
