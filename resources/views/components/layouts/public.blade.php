@props(['title' => null])
@php
    $publicNav = [
        ['home', 'Beranda', ['home']],
        ['public.projects', 'Proyek Terbuka', ['public.projects*']],
        ['public.creators', 'Kreator', ['public.creators', 'talent.public']],
        ['public.categories', 'Kategori & Usaha', ['public.categories']],
        ['public.how', 'Cara Kerja', ['public.how']],
    ];
    $isTalentAuth = auth()->check() && auth()->user()->isTalent();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/Fav-icon.png') }}">
    <title>{{ $title ? $title.' · ' : '' }}SambungKarya</title>
    <meta name="description" content="SambungKarya menghubungkan UMKM Kota dan Kabupaten Bogor dengan kreator digital dari seluruh Jabodetabek.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream-50 text-forest-900">
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:font-bold focus:text-forest-900 focus:shadow-card">Lewati ke konten</a>
<x-flash/>

<header x-data="{ open: false }" class="sticky top-0 z-50 border-b border-line bg-white">
    <div class="mx-auto flex h-[72px] max-w-page items-center justify-between gap-3 px-4 sm:px-6">
        <a href="{{ route('home') }}" aria-label="SambungKarya, ke beranda" class="shrink-0"><x-logo/></a>

        @if($isTalentAuth)
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Menu utama talenta">
                @foreach([['talent.explore','Jelajahi Proyek','search'],['talent.applications','Lamaran Saya','send'],['talent.jobs','Pekerjaan Saya','briefcase']] as [$r,$t,$i])
                    @php $isCur = request()->routeIs($r) || ($r === 'talent.jobs' && request()->routeIs('talent.jobs.*')) || ($r === 'talent.explore' && request()->routeIs('talent.projects.*')); @endphp
                    <a href="{{ Route::has($r) ? route($r) : '#' }}" @if($isCur) aria-current="page" @endif
                       @class(['site-nav-link', 'site-nav-link-active' => $isCur, 'site-nav-link-idle' => ! $isCur])>
                        <x-icon :name="$i" class="size-4"/>{{ $t }}
                    </a>
                @endforeach
            </nav>
        @else
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi publik">
                @foreach($publicNav as [$r, $label, $patterns])
                    @php $isCur = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($r) }}" @if($isCur) aria-current="page" @endif
                       @class(['site-nav-link', 'site-nav-link-active' => $isCur, 'site-nav-link-idle' => ! $isCur])>{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <div class="flex shrink-0 items-center gap-2">
            <span class="hidden items-center gap-1.5 rounded-control border border-line bg-cream-50 px-3 py-2 text-xs font-bold text-forest-900 xl:inline-flex">
                <x-icon name="map-pin" class="size-3.5 text-forest-700"/>Kota &amp; Kab. Bogor
            </span>
            @auth
                @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                <a href="{{ route('notifications.index') }}" class="icon-button relative" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" title="Lihat notifikasi">
                    <x-icon name="bell" class="size-5 text-forest-900"/>
                    @if($unread)<span aria-hidden="true" class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full border-2 border-white bg-accent-500 px-1 text-[10px] font-extrabold leading-4 text-forest-900 tabular-nums">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>
                <div class="relative hidden sm:block" x-data="{ am: false }">
                    <button type="button" @click="am = !am" @keydown.escape="am = false" :aria-expanded="am" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-control border border-line bg-white p-1 pr-2.5 transition-colors hover:bg-mint-50" aria-label="Menu akun">
                        <x-avatar :user="auth()->user()" size="size-8"/><x-icon name="chevron-down" class="size-4 text-ink-600"/>
                    </button>
                    <div x-show="am" x-cloak x-transition.duration.150ms @click.outside="am = false" class="absolute right-0 top-full mt-2 w-64 rounded-2xl border border-line bg-white p-2 shadow-lift">
                        <p class="truncate border-b border-line px-3 py-2 text-sm font-extrabold text-forest-900">{{ auth()->user()->displayName() }}</p>
                        <div class="mt-1 space-y-0.5">
                            @if(auth()->user()->isTalent())
                                @unless(auth()->user()->hasVerifiedEmail())
                                    <a href="{{ route('verification.notice') }}" class="flex min-h-[44px] items-center gap-2 rounded-control bg-cream-100 px-3 text-sm font-bold text-accent-700 hover:bg-cream-50"><x-icon name="shield-alert" class="size-4"/>Verifikasi Email (OTP)</a>
                                @endunless
                                @foreach([['talent.profile','Profil & Portofolio','user-round'],['talent.earnings','Penghasilan','wallet'],['account.edit','Pengaturan Akun','settings']] as [$r,$t,$i])
                                    <a href="{{ Route::has($r) ? route($r) : '#' }}" class="flex min-h-[44px] items-center gap-2.5 rounded-control px-3 text-sm font-semibold text-forest-900 hover:bg-mint-50"><x-icon :name="$i" class="size-4 text-forest-700"/>{{ $t }}</a>
                                @endforeach
                            @else
                                @unless(auth()->user()->hasVerifiedEmail())
                                    <a href="{{ route('verification.notice') }}" class="flex min-h-[44px] items-center gap-2 rounded-control bg-cream-100 px-3 text-sm font-bold text-accent-700 hover:bg-cream-50"><x-icon name="shield-alert" class="size-4"/>Verifikasi Email (OTP)</a>
                                @endunless
                                <a href="{{ auth()->user()->homeUrl() }}" class="flex min-h-[44px] items-center gap-2.5 rounded-control px-3 text-sm font-semibold text-forest-900 hover:bg-mint-50"><x-icon name="layout-grid" class="size-4 text-forest-700"/>Ke dashboard</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="flex min-h-[44px] w-full items-center gap-2.5 rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger-soft"><x-icon name="log-out" class="size-4"/>Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">Daftar</a>
            @endauth
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="mobile-navigation" class="btn btn-outline btn-sm lg:hidden" aria-label="Buka menu navigasi">
                <x-icon name="menu" class="size-5"/><span>Menu</span>
            </button>
        </div>
    </div>

    {{-- Drawer mobile --}}
    <div id="mobile-navigation" x-show="open" x-cloak class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="Menu navigasi">
        <div class="absolute inset-0 bg-forest-900/35" @click="open = false" x-transition.opacity></div>
        <div x-show="open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-200" x-transition:leave-end="translate-x-full"
             x-trap.noscroll="open" @keydown.escape.window="open = false" class="absolute right-0 top-0 flex h-full w-[85%] max-w-sm flex-col gap-1 overflow-y-auto bg-white p-5 shadow-lift">
            <div class="mb-3 flex items-center justify-between border-b border-line pb-3">
                <span class="text-sm font-extrabold text-forest-900">Navigasi</span>
                <button type="button" @click="open = false" class="icon-button" aria-label="Tutup menu"><x-icon name="x" class="size-5"/></button>
            </div>
            @if($isTalentAuth)
                <p class="px-3 py-1 text-xs font-bold uppercase tracking-wider text-ink-600">{{ auth()->user()->displayName() }}</p>
                @foreach([['talent.explore', 'Jelajahi Proyek', 'search', request()->routeIs('talent.explore', 'talent.projects.*')], ['talent.applications', 'Lamaran Saya', 'send', request()->routeIs('talent.applications')], ['talent.jobs', 'Pekerjaan Saya', 'briefcase', request()->routeIs('talent.jobs', 'talent.jobs.*')]] as [$r, $label, $icon, $isCur])
                    <a href="{{ route($r) }}" @click="open = false" @if($isCur) aria-current="page" @endif @class(['mobile-nav-link', 'mobile-nav-link-active' => $isCur, 'mobile-nav-link-idle' => ! $isCur])><x-icon :name="$icon" class="size-5 text-forest-700"/>{{ $label }}</a>
                @endforeach
                <div class="my-2 border-t border-line"></div>
                <a href="{{ route('talent.profile') }}" @click="open = false" class="mobile-nav-link mobile-nav-link-idle"><x-icon name="user-round" class="size-5 text-forest-700"/>Profil &amp; Portofolio</a>
                <a href="{{ route('talent.earnings') }}" @click="open = false" class="mobile-nav-link mobile-nav-link-idle"><x-icon name="wallet" class="size-5 text-forest-700"/>Penghasilan</a>
                <a href="{{ route('account.edit') }}" @click="open = false" class="mobile-nav-link mobile-nav-link-idle"><x-icon name="settings" class="size-5 text-forest-700"/>Pengaturan Akun</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
                    <button type="submit" class="mobile-nav-link w-full text-danger hover:bg-danger-soft"><x-icon name="log-out" class="size-5"/>Keluar</button>
                </form>
            @else
                @foreach($publicNav as [$r, $label, $patterns])
                    @php $isCur = request()->routeIs(...$patterns); @endphp
                    <a href="{{ route($r) }}" @click="open = false" @if($isCur) aria-current="page" @endif
                       @class(['mobile-nav-link', 'mobile-nav-link-active' => $isCur, 'mobile-nav-link-idle' => ! $isCur])>{{ $label }}</a>
                @endforeach
                @auth
                    <div class="my-2 border-t border-line"></div>
                    <a href="{{ auth()->user()->homeUrl() }}" @click="open = false" class="mobile-nav-link mobile-nav-link-idle"><x-icon name="layout-grid" class="size-5 text-forest-700"/>Ke Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
                        <button type="submit" class="mobile-nav-link w-full text-danger hover:bg-danger-soft"><x-icon name="log-out" class="size-5"/>Keluar</button>
                    </form>
                @else
                    <div class="mt-4 grid grid-cols-2 gap-2"><a href="{{ route('login') }}" class="btn btn-outline">Masuk</a><a href="{{ route('register') }}" class="btn btn-primary">Daftar</a></div>
                @endauth
            @endif
            <p class="mt-auto flex items-center gap-1.5 border-t border-line pt-4 text-sm font-semibold text-ink-600"><x-icon name="map-pin" class="size-4 text-forest-700"/>Melayani UMKM Kota &amp; Kab. Bogor</p>
        </div>
    </div>
</header>

<main id="konten" class="flex-1">{{ $slot }}</main>

<footer id="tentang" class="relative mt-16 overflow-hidden bg-gradient-to-br from-forest-900 to-forest-800 text-white">
    <x-landscape class="pointer-events-none absolute inset-x-0 bottom-0 w-full opacity-[0.08]"/>

    <div class="relative mx-auto max-w-page px-4 py-12 sm:px-6 sm:py-16">
        <div class="grid gap-10 border-b border-white/15 pb-10 md:grid-cols-2 lg:grid-cols-[1.45fr_0.8fr_0.8fr_1.1fr]">
            <div class="space-y-5">
                <a href="{{ route('home') }}" aria-label="SambungKarya, ke beranda" class="inline-flex rounded-xl bg-white px-4 py-3">
                    <x-logo :tagline="false"/>
                </a>
                <p class="max-w-sm text-sm leading-relaxed text-mint-100">Menghubungkan UMKM Kota dan Kabupaten Bogor dengan kreator digital dari seluruh Jabodetabek melalui proyek beranggaran jelas.</p>
                <span class="inline-flex items-center gap-2 rounded-control border border-white/20 bg-white/5 px-3.5 py-2 text-xs font-bold text-white">
                    <x-icon name="map-pin" class="size-4 text-accent-400"/>
                    Melayani Kota &amp; Kabupaten Bogor
                </span>
            </div>

            <nav aria-label="Jelajahi SambungKarya" class="space-y-3">
                <h2 class="text-sm font-extrabold uppercase tracking-[0.14em] text-white">Jelajahi</h2>
                <ul class="space-y-1">
                    @foreach([['public.projects', 'Proyek Terbuka'], ['public.creators', 'Direktori Kreator'], ['public.categories', 'Kategori & Usaha'], ['public.how', 'Cara Kerja']] as [$r, $label])
                        <li><a href="{{ route($r) }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-mint-100 transition hover:translate-x-1 hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Akun SambungKarya" class="space-y-3">
                <h2 class="text-sm font-extrabold uppercase tracking-[0.14em] text-white">Akun</h2>
                <ul class="space-y-1">
                    @auth
                        <li><a href="{{ auth()->user()->homeUrl() }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-mint-100 transition hover:translate-x-1 hover:text-white">Dashboard</a></li>
                        <li><a href="{{ route('notifications.index') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-mint-100 transition hover:translate-x-1 hover:text-white">Notifikasi</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-mint-100 transition hover:translate-x-1 hover:text-white">Masuk</a></li>
                        <li><a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-mint-100 transition hover:translate-x-1 hover:text-white">Buat akun</a></li>
                    @endauth
                </ul>
            </nav>

            <div class="rounded-card border border-white/15 bg-forest-800 p-5 sm:p-6">
                <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-accent-400">Mulai hari ini</p>
                <h2 class="mt-2 text-xl font-extrabold leading-tight text-white">Punya proyek yang ingin dikembangkan?</h2>
                <p class="mt-2 text-sm leading-relaxed text-mint-100">Temukan kreator lokal dan mulai kolaborasi dengan anggaran yang jelas.</p>
                <x-button :href="route('register', ['peran' => 'umkm'])" variant="accent" class="mt-5 w-full" icon="store">Pasang proyek UMKM</x-button>
            </div>
        </div>

        <div class="flex flex-col gap-3 pt-6 text-xs font-medium text-mint-100 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ date('Y') }} SambungKarya. Dibuat untuk kolaborasi lokal.</p>
            <a href="{{ route('home') }}" class="inline-flex min-h-[40px] items-center gap-2 text-mint-100 transition hover:text-white">
                <span class="size-2 rounded-full bg-accent-400" aria-hidden="true"></span>
                UMKM Bogor × Kreator Jabodetabek
            </a>
        </div>
    </div>
</footer>
</body>
</html>
