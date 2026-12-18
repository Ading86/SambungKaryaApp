<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengunci seluruh rute UMKM selain Profil Bisnis sampai profil lengkap
 * (termasuk koordinat lokasi & foto toko) dan akun disetujui Super Admin.
 */
class EnsureUmkmApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $profile = $user?->umkmProfile;

        if (! $user || ! $profile || ! $profile->isComplete() || ! $user->isVerified()) {
            return redirect()->route('umkm.profile');
        }

        return $next($request);
    }
}
