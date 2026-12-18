<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PublicPagesController;
use App\Http\Controllers\Talent;
use App\Http\Controllers\Umkm;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
Route::get('/proyek-terbuka', [PublicPagesController::class, 'projects'])->name('public.projects');
Route::get('/proyek-terbuka/{project:slug}', [PublicPagesController::class, 'projectDetail'])->name('public.projects.show');
Route::get('/direktori-kreator', [PublicPagesController::class, 'creators'])->name('public.creators');
Route::get('/kategori-usaha', [PublicPagesController::class, 'categories'])->name('public.categories');
Route::get('/cara-kerja', [PublicPagesController::class, 'howItWorks'])->name('public.how');
Route::post('/webhooks/midtrans', \App\Http\Controllers\MidtransWebhookController::class)->middleware('throttle:120,1')->name('webhooks.midtrans');

// Google OAuth (Socialite) + pilihan peran untuk pengguna baru
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});
Route::get('/pilih-peran', [GoogleController::class, 'chooseRole'])->name('auth.role');
Route::post('/pilih-peran', [GoogleController::class, 'storeRole'])->name('auth.role.store')->middleware('throttle:10,1');

Route::get('/kreator/{username}', [\App\Http\Controllers\PublicProfileController::class, 'show'])->name('talent.public');

// Fallback penyajian file disk public bila symlink/junction public/storage belum terbuat (mis. setelah pindah folder)
Route::get('/storage/{path}', function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($clean === '' || str_contains($clean, '..') || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($clean), 404);

    return response()->file(\Illuminate\Support\Facades\Storage::disk('public')->path($clean));
})->where('path', '.*')->name('storage.fallback');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/kolaborasi/{collaboration}/laporkan', \App\Http\Controllers\CollaborationReportController::class)->middleware('throttle:10,1')->name('collaborations.report');
    Route::get('/akun', [\App\Http\Controllers\AccountController::class, 'edit'])->name('account.edit');
    Route::put('/akun/notifikasi', [\App\Http\Controllers\AccountController::class, 'updatePreferences'])->name('account.preferences');
    Route::put('/akun/password', [\App\Http\Controllers\AccountController::class, 'updatePassword'])->name('account.password');
    Route::get('/notifikasi', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [\App\Http\Controllers\NotificationController::class, 'read'])->name('notifications.read');
});

Route::get('/hasil/{submission}', \App\Http\Controllers\SubmissionDownloadController::class)->middleware(['auth', 'verified'])->name('submissions.download');

// Lampiran proyek (disk privat, dicek policy)
Route::get('/lampiran/{attachment}', [\App\Http\Controllers\ProjectAttachmentController::class, 'show'])->middleware(['auth', 'verified'])->name('attachments.show');

// Kompatibilitas Breeze: /dashboard mengarahkan sesuai role
Route::get('/dashboard', fn () => redirect(auth()->user()->homeUrl()))->middleware(['auth', 'verified'])->name('dashboard');

// ---------- Super Admin ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:super_admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::post('/pengguna/{user}/setujui', [Admin\VerificationController::class, 'approve'])->name('users.approve');
    Route::post('/pengguna/{user}/tolak', [Admin\VerificationController::class, 'reject'])->name('users.reject');
    Route::post('/pengguna/{user}/nonaktifkan', [Admin\VerificationController::class, 'suspend'])->name('users.suspend');
    Route::post('/pengguna/{user}/aktifkan', [Admin\VerificationController::class, 'activate'])->name('users.activate');
    Route::post('/pengguna/{user}/peringatan', [Admin\VerificationController::class, 'warn'])->name('users.warn');
    Route::delete('/pengguna/{user}', [Admin\AccountController::class, 'destroy'])->name('users.destroy');

    Route::get('/umkm', [Admin\AccountController::class, 'index'])->defaults('kind', 'umkm')->name('umkm.index');
    Route::get('/umkm/tambah', [Admin\AccountController::class, 'create'])->defaults('kind', 'umkm')->name('umkm.create');
    Route::post('/umkm', [Admin\AccountController::class, 'store'])->defaults('kind', 'umkm')->name('umkm.store');
    Route::get('/umkm/{user}', [Admin\AccountController::class, 'show'])->defaults('kind', 'umkm')->name('umkm.show');
    Route::get('/umkm/{user}/ubah', [Admin\AccountController::class, 'edit'])->defaults('kind', 'umkm')->name('umkm.edit');
    Route::put('/umkm/{user}', [Admin\AccountController::class, 'update'])->defaults('kind', 'umkm')->name('umkm.update');

    Route::get('/kreator', [Admin\AccountController::class, 'index'])->defaults('kind', 'creator')->name('creators.index');
    Route::get('/kreator/tambah', [Admin\AccountController::class, 'create'])->defaults('kind', 'creator')->name('creators.create');
    Route::post('/kreator', [Admin\AccountController::class, 'store'])->defaults('kind', 'creator')->name('creators.store');
    Route::get('/kreator/{user}', [Admin\AccountController::class, 'show'])->defaults('kind', 'creator')->name('creators.show');
    Route::get('/kreator/{user}/ubah', [Admin\AccountController::class, 'edit'])->defaults('kind', 'creator')->name('creators.edit');
    Route::put('/kreator/{user}', [Admin\AccountController::class, 'update'])->defaults('kind', 'creator')->name('creators.update');

    Route::get('/proyek', [Admin\ProjectController::class, 'index'])->name('projects.index');
    Route::get('/proyek/{project}', [Admin\ProjectController::class, 'show'])->name('projects.show');
    Route::post('/proyek/{project}/sembunyikan', [Admin\ProjectController::class, 'toggleHidden'])->name('projects.hide');
    Route::post('/proyek/{project}/tutup-paksa', [Admin\ProjectController::class, 'forceClose'])->name('projects.force-close');

    Route::get('/wilayah', [Admin\RegionController::class, 'index'])->name('regions.index');
    Route::post('/wilayah', [Admin\RegionController::class, 'store'])->name('regions.store');
    Route::put('/wilayah/{region}', [Admin\RegionController::class, 'update'])->name('regions.update');
    Route::delete('/wilayah/{region}', [Admin\RegionController::class, 'destroy'])->name('regions.destroy');

    Route::get('/keuangan', [Admin\FinanceController::class, 'index'])->name('finance.index');
    Route::post('/payout/{payout}/transfer', [Admin\FinanceController::class, 'transfer'])->name('payouts.transfer');
    Route::get('/payout/{payout}/bukti', [Admin\FinanceController::class, 'proof'])->name('payouts.proof');
    Route::post('/pembayaran/{payment}/refund', [Admin\FinanceController::class, 'refund'])->name('payments.refund');
    Route::get('/pembayaran/{payment}/bukti-refund', [Admin\FinanceController::class, 'refundProof'])->name('payments.refund-proof');

    Route::get('/ulasan-laporan', [Admin\ReviewReportController::class, 'index'])->name('reviews.index');
    Route::post('/ulasan/{review}/toggle', [Admin\ReviewReportController::class, 'toggleReview'])->name('reviews.toggle');
    Route::post('/laporan/{report}/tinjau', [Admin\ReviewReportController::class, 'review'])->name('reports.review');
    Route::post('/laporan/{report}/selesai', [Admin\ReviewReportController::class, 'resolve'])->name('reports.resolve');
    Route::get('/ekspor', [Admin\ReviewReportController::class, 'export'])->name('export');

    Route::get('/pengaturan', [Admin\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::put('/pengaturan/kategori/{category}', [Admin\SettingsController::class, 'updateCategory'])->name('settings.category');
    Route::put('/pengaturan/wilayah-layanan', [Admin\SettingsController::class, 'updateServiceAreas'])->name('settings.areas');

    Route::get('/audit-trail', [Admin\AuditTrailController::class, 'index'])->name('audit.index');
    Route::get('/audit-trail/ekspor', [Admin\AuditTrailController::class, 'export'])->name('audit.export');

    Route::post('/cari-lokasi', [Admin\AccountController::class, 'lookupLocation'])->name('lookup-location')->middleware('throttle:30,1');
    Route::get('/cari', Admin\SearchController::class)->name('search');
});

// ---------- UMKM ----------
Route::prefix('umkm')->name('umkm.')->middleware(['auth', 'verified', 'role:umkm'])->group(function () {
    Route::get('/profil', [Umkm\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [Umkm\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profil/cari-lokasi', [Umkm\ProfileController::class, 'lookupLocation'])->name('profile.lookup')->middleware('throttle:30,1');

    Route::middleware('umkm.approved')->group(function () {
        Route::get('/', Umkm\DashboardController::class)->name('dashboard');

        Route::get('/proyek', [Umkm\ProjectController::class, 'index'])->name('projects.index');
        Route::get('/proyek/buat', [Umkm\ProjectController::class, 'create'])->name('projects.create');
        Route::post('/proyek', [Umkm\ProjectController::class, 'store'])->name('projects.store')->middleware('throttle:20,1');
        Route::get('/proyek/{project}', [Umkm\ProjectController::class, 'show'])->name('projects.show');
        Route::get('/proyek/{project}/ubah', [Umkm\ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/proyek/{project}', [Umkm\ProjectController::class, 'update'])->name('projects.update');
        Route::post('/proyek/{project}/terbitkan', [Umkm\ProjectController::class, 'publish'])->name('projects.publish');
        Route::post('/proyek/{project}/tutup', [Umkm\ProjectController::class, 'close'])->name('projects.close');
        Route::delete('/proyek/{project}', [Umkm\ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::get('/pelamar', [Umkm\ApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/proyek/{project}/pelamar', [Umkm\ApplicantController::class, 'forProject'])->name('projects.applicants');
        Route::get('/proyek/{project}/bandingkan', [Umkm\ApplicantController::class, 'compare'])->name('projects.compare');
        Route::post('/lamaran/{application}/pertimbangkan', [Umkm\ApplicantController::class, 'shortlist'])->name('applications.shortlist');
        Route::post('/lamaran/{application}/tolak', [Umkm\ApplicantController::class, 'reject'])->name('applications.reject');
        Route::post('/lamaran/{application}/pilih', [Umkm\ApplicantController::class, 'accept'])->name('applications.accept')->middleware('can.act');

        Route::get('/kolaborasi', [Umkm\CollaborationController::class, 'index'])->name('collaborations.index');
        Route::get('/kolaborasi/{collaboration}', [Umkm\CollaborationController::class, 'show'])->name('collaborations.show');
        Route::post('/kolaborasi/{collaboration}/selesai', [Umkm\CollaborationController::class, 'complete'])->name('collaborations.complete');
        Route::post('/kolaborasi/{collaboration}/revisi', [Umkm\CollaborationController::class, 'revision'])->name('collaborations.revision');
        Route::post('/kolaborasi/{collaboration}/ulasan', [Umkm\CollaborationController::class, 'review'])->name('collaborations.review');

        Route::get('/pembayaran', [Umkm\PaymentController::class, 'index'])->name('payments.index');
        Route::get('/pembayaran/{collaboration}/bayar', [Umkm\PaymentController::class, 'checkout'])->name('payments.checkout');
        Route::get('/pembayaran/{collaboration}/status', [Umkm\PaymentController::class, 'status'])->name('payments.status');
        if (app()->environment('local')
            && config('services.midtrans.simulation_enabled')
            && ! config('services.midtrans.is_production')) {
            Route::post('/pembayaran/{payment}/simulasi', [Umkm\PaymentController::class, 'simulate'])->name('payments.simulate');
        }
        Route::get('/pembayaran/{payment}/invoice', [Umkm\PaymentController::class, 'invoice'])->name('payments.invoice');
    });
});

// ---------- Talenta (layout publik, tanpa dashboard) ----------
Route::prefix('talenta')->name('talent.')->middleware(['auth', 'verified', 'role:talent'])->group(function () {
    Route::get('/jelajahi', Talent\ExploreController::class)->name('explore');
    Route::get('/proyek/{project:slug}', [Talent\ProjectController::class, 'show'])->name('projects.show');
    Route::post('/proyek/{project:slug}/lamar', [Talent\ProjectController::class, 'apply'])->name('projects.apply')->middleware(['can.act', 'throttle:10,1']);

    Route::get('/lamaran', [Talent\ApplicationController::class, 'index'])->name('applications');
    Route::post('/lamaran/{application}/tarik', [Talent\ApplicationController::class, 'withdraw'])->name('applications.withdraw');

    Route::get('/pekerjaan', [Talent\JobController::class, 'index'])->name('jobs');
    Route::get('/pekerjaan/{collaboration}', [Talent\JobController::class, 'show'])->name('jobs.show');
    Route::post('/pekerjaan/{collaboration}/kirim', [Talent\JobController::class, 'submit'])->name('jobs.submit')->middleware('throttle:10,1');

    Route::get('/profil', [Talent\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [Talent\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/portofolio', [Talent\PortfolioController::class, 'index'])->name('portfolio');
    Route::post('/portofolio', [Talent\PortfolioController::class, 'store'])->name('portfolio.store');
    Route::post('/portofolio/urutan', [Talent\PortfolioController::class, 'reorder'])->name('portfolio.reorder');
    Route::put('/portofolio/{item}', [Talent\PortfolioController::class, 'update'])->name('portfolio.update');
    Route::delete('/portofolio/{item}', [Talent\PortfolioController::class, 'destroy'])->name('portfolio.destroy');

    Route::get('/onboarding/{step?}', [Talent\OnboardingController::class, 'show'])->whereNumber('step')->name('onboarding');
    Route::post('/onboarding/portofolio', [Talent\OnboardingController::class, 'savePortfolio'])->name('onboarding.portfolio');
    Route::post('/onboarding/{step}/lewati', [Talent\OnboardingController::class, 'skip'])->whereNumber('step')->name('onboarding.skip');
    Route::post('/onboarding/selesai', [Talent\OnboardingController::class, 'finish'])->name('onboarding.finish');
    Route::post('/onboarding/{step}', [Talent\OnboardingController::class, 'saveProfile'])->whereNumber('step')->name('onboarding.save');

    Route::get('/penghasilan', [Talent\EarningsController::class, 'index'])->name('earnings');
    Route::post('/penghasilan/rekening', [Talent\EarningsController::class, 'storeAccount'])->name('earnings.accounts.store');
    Route::post('/penghasilan/rekening/{account}/utama', [Talent\EarningsController::class, 'makeDefault'])->name('earnings.accounts.default');
    Route::delete('/penghasilan/rekening/{account}', [Talent\EarningsController::class, 'destroyAccount'])->name('earnings.accounts.destroy');
});

require __DIR__.'/auth.php';
