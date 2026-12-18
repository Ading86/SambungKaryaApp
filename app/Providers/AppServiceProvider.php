<?php

namespace App\Providers;

use App\Contracts\PayoutGateway;
use App\Contracts\SnapGateway;
use App\Payments\ManualPayoutGateway;
use App\Payments\MidtransSnapGateway;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SnapGateway::class, MidtransSnapGateway::class);
        // Ganti ke gateway Iris di sini bila akses tersedia.
        $this->app->bind(PayoutGateway::class, ManualPayoutGateway::class);
    }

    public function boot(): void
    {
        if (app()->environment('production') && config('services.midtrans.simulation_enabled')) {
            throw new LogicException('MIDTRANS_SIMULATION_ENABLED must be false in production.');
        }

        $trustedProxies = config('app.trusted_proxies');
        if (array_intersect(['*', '**', '0.0.0.0/0', '::/0', 'REMOTE_ADDR'], $trustedProxies)) {
            throw new LogicException('TRUSTED_PROXIES must contain explicit proxy addresses, not wildcard values.');
        }
        TrustProxies::at($trustedProxies);
        Paginator::defaultView('vendor.pagination.sambungkarya');
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by($r->input('email').'|'.$r->ip()));
    }
}
