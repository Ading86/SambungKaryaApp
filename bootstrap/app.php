<?php

use App\Http\Middleware\EnsureCanAct;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUmkmApproved;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureRole::class,
            'can.act' => EnsureCanAct::class,
            'umkm.approved' => EnsureUmkmApproved::class,
        ]);
        // Webhook Midtrans (Fase 4) dikecualikan dari CSRF, tetapi WAJIB verifikasi signature_key.
        $middleware->validateCsrfTokens(except: ['webhooks/midtrans']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
