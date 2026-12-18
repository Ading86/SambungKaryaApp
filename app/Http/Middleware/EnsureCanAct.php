<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Aksi penting (posting, melamar) hanya bila verifikasi tidak diwajibkan atau akun sudah terverifikasi. */
class EnsureCanAct
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->canActPublicly()) {
            return back()->with('warning', 'Akun Anda masih menunggu verifikasi dari admin. Setelah disetujui, Anda bisa melanjutkan.');
        }

        return $next($request);
    }
}
