<?php

namespace Tests\Feature;

use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailOtpNotification;
use App\Services\EmailOtpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\Concerns\SeedsBasics;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase, SeedsBasics;

    protected function setUp(): void { parent::setUp(); $this->seedBasics(); }

    public function test_reset_password_tidak_membocorkan_email_terdaftar(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ada@test.test']);
        $a = $this->post(route('password.email'), ['email' => 'ada@test.test']);
        $b = $this->post(route('password.email'), ['email' => 'tidak-ada@test.test']);
        $a->assertSessionHas('status');
        $this->assertSame(session('status'), $b->getSession()->get('status'));
        $b->assertSessionHasNoErrors();
    }

    public function test_daftar_umkm_wajib_wilayah_layanan(): void
    {
        $jakarta = \App\Models\Region::where('slug', 'dki-jakarta')->value('id');
        $this->post(route('register'), ['role' => 'umkm', 'name' => 'Budi', 'email' => 'budi@test.test', 'password' => 'password123', 'password_confirmation' => 'password123',
            'business_name' => 'Warung Budi', 'business_type_id' => 1, 'region_id' => $jakarta, 'phone' => '081234567890'])->assertSessionHasErrors('region_id');
        $this->assertDatabaseMissing('users', ['email' => 'budi@test.test']);
    }

    public function test_daftar_role_tidak_boleh_admin(): void
    {
        $this->post(route('register'), ['role' => 'super_admin', 'name' => 'X', 'email' => 'x@test.test', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertSessionHasErrors('role');
    }

    public function test_login_google_pengguna_baru_memilih_peran(): void
    {
        $this->mockGoogle('g-123', 'baru@gmail.test', 'Pengguna Baru');
        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.role'));
        $this->post(route('auth.role.store'), ['role' => 'talent', 'name' => 'Pengguna Baru'])->assertRedirect();
        $u = User::where('email', 'baru@gmail.test')->first();
        $this->assertSame('talent', $u->role->value);
        $this->assertSame('g-123', $u->google_id);
        $this->assertNotNull($u->talentProfile);
    }

    public function test_login_google_menyambungkan_akun_dengan_email_sama(): void
    {
        $existing = User::factory()->create(['email' => 'lama@gmail.test']);
        $this->mockGoogle('g-999', 'lama@gmail.test', 'Lama');
        $this->get(route('auth.google.callback'))->assertRedirect();
        $this->assertSame('g-999', $existing->fresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_login_google_tidak_menyambungkan_email_yang_belum_terverifikasi(): void
    {
        $existing = User::factory()->create(['email' => 'belum-terverifikasi@gmail.test']);
        $this->mockGoogle('g-unverified', 'belum-terverifikasi@gmail.test', 'Pengguna', false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull($existing->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_login_google_tidak_membuat_akun_dengan_email_belum_terverifikasi(): void
    {
        $this->mockGoogle('g-unverified-new', 'baru-belum-terverifikasi@gmail.test', 'Pengguna', false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'baru-belum-terverifikasi@gmail.test']);
    }

    public function test_registrasi_mengirim_otp_hash_dan_memblokir_dashboard_sebelum_verifikasi(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'role' => 'talent',
            'name' => 'Raka Kreator',
            'email' => 'raka@test.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'raka@test.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        $otp = EmailOtp::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($otp->used_at);
        $this->assertSame(0, $otp->attempts);

        Notification::assertSentTo($user, VerifyEmailOtpNotification::class, function ($notification) use ($otp) {
            return strlen($notification->code) === 6
                && ctype_digit($notification->code)
                && $notification->code !== $otp->code_hash
                && Hash::check($notification->code, $otp->code_hash);
        });

        // Belum verifikasi email -> diblokir dari dashboard & diarahkan ke halaman OTP
        $this->actingAs($user)->get(route('talent.onboarding'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_verifikasi_otp_valid_berhasil_dan_satu_kali_pakai(): void
    {
        Notification::fake();
        $user = User::factory()->talent()->unverifiedEmail()->create();
        $user->talentProfile()->create(['display_name' => 'Test', 'username' => 'test-otp']);

        $sentCode = null;
        app(EmailOtpService::class)->issueAndSend($user, enforceCooldown: false);
        Notification::assertSentTo($user, VerifyEmailOtpNotification::class, function ($n) use (&$sentCode) {
            $sentCode = $n->code;
            return true;
        });

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['otp' => $sentCode])
            ->assertRedirect(route('talent.onboarding'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull(EmailOtp::where('user_id', $user->id)->first()->used_at);

        // Kode OTP yang sama tidak bisa dipakai ulang
        $res = app(EmailOtpService::class)->verify($user->fresh(), $sentCode);
        $this->assertTrue($res['ok']); // User sudah verified
        $this->assertSame(1, EmailOtp::where('user_id', $user->id)->whereNotNull('used_at')->count());
    }

    public function test_otp_salah_maksimal_5_percobaan_dan_kadaluwarsa_ditolak(): void
    {
        Notification::fake();
        $user = User::factory()->talent()->unverifiedEmail()->create();

        app(EmailOtpService::class)->issueAndSend($user, enforceCooldown: false);

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($user)
                ->post(route('verification.otp.verify'), ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }

        $otp = EmailOtp::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame(5, $otp->attempts);
        $this->assertNotNull($otp->used_at);
        $this->assertNull($user->fresh()->email_verified_at);

        // Uji OTP kedaluwarsa (> 5 menit)
        $expiredCode = null;
        Notification::fake();
        app(EmailOtpService::class)->issueAndSend($user, enforceCooldown: false);
        Notification::assertSentTo($user, VerifyEmailOtpNotification::class, function ($n) use (&$expiredCode) {
            $expiredCode = $n->code;
            return true;
        });
        EmailOtp::where('user_id', $user->id)->whereNull('used_at')->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['otp' => $expiredCode])
            ->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_kirim_ulang_otp_dibatasi_cooldown_60_detik(): void
    {
        Notification::fake();
        $user = User::factory()->talent()->unverifiedEmail()->create();

        app(EmailOtpService::class)->issueAndSend($user, enforceCooldown: false);

        // Langsung kirim ulang -> ditolak oleh cooldown
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('warning');

        // Setelah cooldown lewat -> berhasil kirim kode baru
        EmailOtp::where('user_id', $user->id)->update(['last_sent_at' => now()->subSeconds(65)]);
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'otp-sent');

        $this->assertSame(2, EmailOtp::where('user_id', $user->id)->count());
    }

    public function test_reset_password_dikirim_langsung_dan_berhasil_ubah_sandi(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lupa@gmail.test']);

        $this->post(route('password.email'), ['email' => 'lupa@gmail.test'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $this->assertNotInstanceOf(ShouldQueue::class, $notification);
            $token = $notification->token;
            return ! empty($token);
        });

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'lupa@gmail.test',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
    }

    public function test_reset_password_notification_menggunakan_host_kanonis(): void
    {
        $user = User::factory()->create(['email' => 'lupa-host@gmail.test']);
        URL::forceRootUrl('https://attacker.example');

        $resetUrl = (new ResetPasswordNotification('reset-token'))->toMail($user)->viewData['url'];

        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/reset-password/reset-token', $resetUrl);
        $this->assertStringNotContainsString('attacker.example', $resetUrl);
    }

    private function mockGoogle(string $id, string $email, string $name, bool $emailVerified = true): void
    {
        $su = (new SocialiteUser)->setRaw(['email_verified' => $emailVerified])->map(['id' => $id, 'name' => $name, 'email' => $email]);
        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($su);
        $factory = Mockery::mock(SocialiteFactory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        $this->app->instance(SocialiteFactory::class, $factory);
    }
}
