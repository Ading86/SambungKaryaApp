@props(['title' => 'Beranda'])
@php
    $menu = [
        ['umkm.dashboard', 'Beranda', 'house', ['umkm.dashboard']],
        ['umkm.projects.index', 'Proyek Saya', 'briefcase', ['umkm.projects.index', 'umkm.projects.create', 'umkm.projects.show', 'umkm.projects.edit']],
        ['umkm.applicants.index', 'Pelamar', 'users', ['umkm.applicants.*', 'umkm.projects.applicants', 'umkm.projects.compare']],
        ['umkm.collaborations.index', 'Kolaborasi', 'handshake', ['umkm.collaborations.*']],
        ['umkm.payments.index', 'Pembayaran', 'wallet', ['umkm.payments.*']],
        ['umkm.profile', 'Profil Bisnis', 'store', ['umkm.profile']],
    ];
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $profile = $user->umkmProfile;
    $umkmUnlocked = $user->isVerified() && ($profile?->isComplete() ?? false);
    $newApplicantsCount = ($umkmUnlocked && $profile)
        ? \App\Models\Application::whereHas('project', fn ($q) => $q->where('umkm_profile_id', $profile->id))
            ->where('status', \App\Enums\ApplicationStatus::Submitted->value)
            ->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Fav-icon.png') }}">
    <title>{{ $title }} · SambungKarya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ side: false }" @keydown.escape.window="side = false" class="overflow-x-clip bg-cream-50 text-forest-900">
<x-flash/>
<div x-show="side" x-cloak class="fixed inset-0 z-40 bg-forest-900/35 lg:hidden" @click="side = false" x-transition.opacity></div>
<aside id="umkm-navigation" :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" :aria-hidden="!side && window.innerWidth < 1024" :inert="!side && window.innerWidth < 1024" x-trap.noscroll="side && window.innerWidth < 1024"
       class="fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r border-line bg-white text-forest-900 transition-transform duration-200" aria-label="Menu UMKM">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <a href="{{ $umkmUnlocked ? route('umkm.dashboard') : route('umkm.profile') }}" aria-label="SambungKarya, ke beranda UMKM"><x-logo/></a>
        <button type="button" class="btn btn-outline btn-sm !size-10 !px-0 !py-0 lg:hidden" @click="side = false" aria-label="Tutup menu">
            <x-icon name="x" class="size-4"/>
        </button>
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-5" aria-label="Navigasi UMKM">
        <p class="mb-2 px-3 text-xs font-bold uppercase tracking-[0.08em] text-ink-600">Kelola Usaha</p>
        @foreach($menu as [$r, $t, $i, $patterns])
            @php
                $active = request()->routeIs(...$patterns);
                $locked = ! $umkmUnlocked && $r !== 'umkm.profile';
            @endphp
            @if($locked)
                <span aria-disabled="true" title="Lengkapi Profil Bisnis &amp; tunggu persetujuan admin untuk membuka menu ini"
                      class="sidebar-nav-link-disabled cursor-not-allowed">
                    <span class="sidebar-nav-icon opacity-60"><x-icon :name="$i" class="size-[18px]"/></span>
                    <span class="flex-1">{{ $t }}</span>
                    <x-icon name="lock" class="size-3.5 shrink-0 text-ink-400"/>
                </span>
            @else
                <a href="{{ Route::has($r) ? route($r) : '#' }}" @if($active) aria-current="page" @endif
                   @class([
                       'sidebar-nav-link',
                       'sidebar-nav-link-active' => $active,
                       'sidebar-nav-link-idle' => ! $active,
                   ])>
                    <span class="sidebar-nav-icon"><x-icon :name="$i" class="size-[18px]"/></span>
                    <span class="flex-1">{{ $t }}</span>
                    @if($r === 'umkm.applicants.index' && $newApplicantsCount > 0)
                        <span class="inline-flex min-w-6 justify-center rounded-full border border-accent-700/10 bg-accent-500 px-2 py-0.5 text-[11px] font-extrabold leading-4 text-forest-900 tabular-nums" title="{{ $newApplicantsCount }} pelamar baru menunggu ditinjau">{{ $newApplicantsCount > 99 ? '99+' : $newApplicantsCount }}</span>
                    @endif
                </a>
            @endif
        @endforeach

        @unless($umkmUnlocked)
            <p class="mt-4 rounded-card border border-line bg-cream-50 px-3.5 py-3 text-xs leading-relaxed text-ink-600">
                Menu lain terbuka otomatis setelah Profil Bisnis lengkap (alamat, peta lokasi, foto toko) dan disetujui admin.
            </p>
        @endunless
    </nav>

    <div class="border-t border-line p-3.5">
        <div class="flex items-center gap-3 rounded-card bg-cream-50 p-2.5">
            <x-avatar :user="$user" size="size-10"/>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-forest-900">{{ $user->name }}</p>
                <p class="truncate text-xs font-medium text-ink-600">{{ $profile?->business_name ?? 'Akun UMKM' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Keluar" aria-label="Keluar" class="btn btn-outline !size-11 !px-0 !py-0 !border-transparent !shadow-none hover:!border-danger/20 hover:!bg-danger-soft hover:!text-danger">
                    <x-icon name="log-out" class="size-4"/>
                </button>
            </form>
        </div>
    </div>
</aside>

<div class="min-w-0 lg:pl-[264px]">
    <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-line bg-white/90 px-4 backdrop-blur-sm sm:px-8">
        <button type="button" class="btn btn-outline btn-sm shrink-0 lg:hidden" @click="side = true" aria-controls="umkm-navigation" :aria-expanded="side" aria-label="Buka menu">
            <x-icon name="menu" class="size-5"/><span>Menu</span>
        </button>
        <span class="hidden items-center gap-2 text-sm font-semibold text-ink-600 sm:inline-flex">
            <x-icon name="calendar" class="size-4 text-forest-700"/>{{ now()->translatedFormat('l, j F Y') }}
        </span>
        <div class="ml-auto flex items-center gap-2.5">
            <a href="{{ route('notifications.index') }}" class="icon-button relative" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" title="Lihat notifikasi">
                <x-icon name="bell" class="size-5 text-forest-900"/>
                @if($unread)<span aria-hidden="true" class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full border-2 border-white bg-accent-500 px-1 text-[10px] font-extrabold leading-4 text-forest-900 tabular-nums">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
            </a>
        </div>
    </header>
    <main class="mx-auto max-w-6xl p-4 sm:p-8">
        @if($user->isRejected())
            <div class="mb-6 rounded-xl border border-danger/30 bg-danger-soft p-5 text-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <x-icon name="triangle-alert" class="mt-0.5 size-5 shrink-0 text-danger"/>
                        <div class="min-w-0 space-y-1.5">
                            <p class="font-extrabold text-danger">Pengajuan Verifikasi Usaha Ditolak</p>
                            <p class="text-forest-900">
                                <span class="font-bold">Alasan admin:</span>
                                {{ $user->rejection_reason ?: 'Data profil usaha belum memenuhi ketentuan verifikasi.' }}
                            </p>
                        </div>
                    </div>
                    @unless(request()->routeIs('umkm.profile'))
                        <x-button :href="route('umkm.profile')" variant="danger" size="sm">Perbaiki di Profil Bisnis</x-button>
                    @endunless
                </div>
            </div>
        @elseif(! $user->canActPublicly())
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-accent-400/50 bg-cream-100 p-4 text-sm font-semibold text-accent-700">
                <div class="flex items-start gap-3">
                    <x-icon name="clock" class="mt-0.5 size-5 shrink-0"/>
                    @if($profile?->isComplete())
                        <p class="min-w-0 flex-1 leading-relaxed">Profil bisnis Anda sudah lengkap (termasuk alamat, titik peta lokasi, dan foto toko) dan sedang menunggu persetujuan admin.</p>
                    @else
                        <p class="min-w-0 flex-1 leading-relaxed">Lengkapi data Profil Bisnis Anda (deskripsi usaha, alamat lengkap, titik lokasi di peta interaktif, dan foto toko) agar admin dapat memverifikasi akun Anda.</p>
                    @endif
                </div>
                @unless(request()->routeIs('umkm.profile') || $profile?->isComplete())
                    <x-button :href="route('umkm.profile')" size="sm">Lengkapi Profil Bisnis</x-button>
                @endunless
            </div>
        @endif
        {{ $slot }}
    </main>
</div>
</body>
</html>
