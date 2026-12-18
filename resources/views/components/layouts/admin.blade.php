@props(['title' => 'Dashboard', 'pendingCount' => 0])
@php
    $groups = [
        'Utama' => [
            ['admin.dashboard', 'Dashboard', 'house'],
            ['admin.umkm.index', 'Manajemen UMKM', 'store'],
            ['admin.creators.index', 'Manajemen Kreator', 'user-round'],
            ['admin.projects.index', 'Manajemen Proyek', 'briefcase'],
        ],
        'Operasional' => [
            ['admin.finance.index', 'Transaksi & Payout', 'wallet'],
            ['admin.reviews.index', 'Ulasan & Laporan', 'star'],
            ['admin.regions.index', 'Manajemen Wilayah', 'map-pin'],
            ['admin.audit.index', 'Audit Trail', 'history'],
            ['admin.settings.index', 'Pengaturan', 'settings'],
        ],
    ];
    $pendingByRole = \App\Models\User::where('status', \App\Enums\UserStatus::Pending->value)
        ->whereIn('role', [\App\Enums\UserRole::Umkm->value, \App\Enums\UserRole::Talent->value])
        ->selectRaw('role, count(*) as total')
        ->groupBy('role')
        ->pluck('total', 'role');
    $pendingUmkm = (int) ($pendingByRole[\App\Enums\UserRole::Umkm->value] ?? 0);
    $pendingCreator = (int) ($pendingByRole[\App\Enums\UserRole::Talent->value] ?? 0);
    $financeCounts = \App\Http\Controllers\Admin\FinanceController::pendingCounts();
    $openReportsCount = \App\Models\IssueReport::whereIn('status', ['open', 'reviewing'])->count();
    $unread = auth()->user()->unreadNotifications()->count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Fav-icon.png') }}">
    <title>{{ $title }} · Admin SambungKarya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ side: false }" @keydown.escape.window="side = false" class="overflow-x-clip bg-cream-50 text-forest-900">
<x-flash/>

<div x-show="side" x-cloak class="fixed inset-0 z-40 bg-forest-900/35 lg:hidden" @click="side = false" x-transition.opacity></div>
<aside id="admin-navigation" :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" :aria-hidden="!side && window.innerWidth < 1024" :inert="!side && window.innerWidth < 1024" x-trap.noscroll="side && window.innerWidth < 1024"
       class="fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r border-line bg-white text-forest-900 transition-transform duration-200" aria-label="Menu admin">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <a href="{{ route('admin.dashboard') }}" aria-label="SambungKarya Admin, ke dashboard"><x-logo/></a>
        <button type="button" class="btn btn-outline btn-sm !size-10 !px-0 !py-0 lg:hidden" @click="side = false" aria-label="Tutup menu">
            <x-icon name="x" class="size-4"/>
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi admin">
        @foreach($groups as $group => $items)
            <div>
                <p class="mb-2 px-3 text-xs font-bold uppercase tracking-[0.08em] text-ink-600">{{ $group }}</p>
                <div class="space-y-0.5">
                    @foreach($items as [$r, $t, $i])
                        @php $active = request()->routeIs($r) || (Str::contains($r, '.index') && request()->routeIs(Str::before($r, '.index').'.*')); @endphp
                        @php
                            [$badgeCount, $badgeTitle] = match ($r) {
                                'admin.umkm.index' => [$pendingUmkm, 'UMKM menunggu verifikasi'],
                                'admin.creators.index' => [$pendingCreator, 'Kreator menunggu verifikasi'],
                                'admin.finance.index' => [
                                    $financeCounts['total'],
                                    trim(implode(', ', array_filter([
                                        $financeCounts['payout'] ? $financeCounts['payout'].' payout belum dikirim' : null,
                                        $financeCounts['refund'] ? $financeCounts['refund'].' siap direfund' : null,
                                    ]))) ?: 'Tidak ada antrean',
                                ],
                                'admin.reviews.index' => [$openReportsCount, 'Laporan kendala perlu ditangani'],
                                default => [0, ''],
                            };
                            $badgeDisplay = $badgeCount > 99 ? '99+' : $badgeCount;
                        @endphp
                        <a href="{{ Route::has($r) ? route($r) : '#' }}" @if($active) aria-current="page" @endif
                           @if($badgeCount) aria-label="{{ $t }}. {{ $badgeTitle }}: {{ $badgeCount }}" @endif
                           @class([
                               'sidebar-nav-link',
                               'sidebar-nav-link-active' => $active,
                               'sidebar-nav-link-idle' => ! $active,
                           ])>
                            <span class="sidebar-nav-icon">
                                <x-icon :name="$i" class="size-[18px]"/>
                            </span>
                            <span class="flex-1">{{ $t }}</span>
                            @if($badgeCount)
                                <span aria-hidden="true" class="inline-flex min-w-6 justify-center rounded-full border border-accent-700/10 bg-accent-500 px-2 py-0.5 text-[11px] font-extrabold leading-4 text-forest-900 tabular-nums">{{ $badgeDisplay }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-line p-3.5">
        <div class="flex items-center gap-3 rounded-card bg-cream-50 p-2.5">
            <x-avatar :user="auth()->user()" size="size-10"/>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-forest-900">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs font-medium text-ink-600">Super Admin</p>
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
    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white/90 px-4 backdrop-blur-sm sm:px-8">
        <button type="button" class="btn btn-outline btn-sm shrink-0 lg:hidden" @click="side = true" aria-controls="admin-navigation" :aria-expanded="side" aria-label="Buka menu">
            <x-icon name="menu" class="size-5"/><span>Menu</span>
        </button>
        <form action="{{ Route::has('admin.search') ? route('admin.search') : '#' }}" method="GET" role="search" class="relative max-w-md flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-600"/>
            <input type="search" name="q" data-global-search placeholder="Cari pengguna, proyek, atau laporan..." aria-label="Pencarian global" class="field !rounded-lg !border-line !bg-white !py-2 !pl-10 !pr-16 !text-sm">
            <kbd class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-line bg-cream-50 px-1.5 py-0.5 text-[11px] font-bold text-ink-600 sm:block">Ctrl K</kbd>
        </form>
        <div class="ml-auto flex items-center gap-3">
            <a href="{{ route('notifications.index') }}" class="icon-button relative" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" title="Lihat notifikasi">
                <x-icon name="bell" class="size-5 text-forest-900"/>
                @if($unread)
                    <span aria-hidden="true" class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full border-2 border-white bg-accent-500 px-1 text-[10px] font-extrabold leading-4 text-forest-900 tabular-nums">{{ $unread > 99 ? '99+' : $unread }}</span>
                @endif
            </a>
            <span class="hidden items-center gap-2 border-l border-line pl-3 text-sm font-medium text-ink-600 md:inline-flex">
                <x-icon name="calendar" class="size-4 text-forest-700"/>{{ now()->translatedFormat('D, j M Y') }}
            </span>
        </div>
    </header>
    <main class="mx-auto max-w-[1440px] p-4 sm:p-8 lg:p-10">{{ $slot }}</main>
</div>
</body>
</html>
