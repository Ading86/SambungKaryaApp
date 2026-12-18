@props(['title' => 'Masuk', 'heading' => null, 'subtitle' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/Fav-icon.png') }}">
    <title>{{ $title }} · SambungKarya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cream-50 text-forest-900">
<x-flash/>
<div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
    <main class="flex flex-col px-5 py-6 sm:px-10 lg:px-14">
        <a href="{{ route('home') }}" aria-label="Ke beranda" class="w-fit"><x-logo/></a>
        <div class="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center py-8 sm:py-10">
            @if($heading)<h1 class="page-title font-bold">{{ $heading }}</h1>@endif
            @if($subtitle)<p class="mt-2 text-ink-600">{{ $subtitle }}</p>@endif
            <div class="mt-7 rounded-surface border border-line bg-white p-5 shadow-card sm:p-8">{{ $slot }}</div>
        </div>
    </main>
    <aside class="relative hidden overflow-hidden bg-forest-900 text-white lg:flex lg:flex-col" aria-hidden="true">
        <img src="{{ asset_image('bogor-cta') }}" alt="" width="1600" height="900" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover opacity-40">
        <div class="absolute inset-0 bg-forest-900/65"></div>
        <div class="relative z-10 flex min-h-full flex-col justify-between p-8 xl:p-12">
            <div>
                <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.1em] text-mint-100">
                    <span class="size-2 rounded-full bg-accent-400" aria-hidden="true"></span>
                    Connect · Create · Grow
                </p>
                <p class="mt-7 max-w-lg text-4xl font-bold leading-tight text-white xl:text-5xl">Karya lokal Bogor, dikerjakan bersama kreator Jabodetabek.</p>
                <p class="mt-4 max-w-md text-base leading-relaxed text-mint-100">Anggaran proyek ditentukan UMKM di awal dan dana ditahan aman sampai hasil disetujui.</p>
            </div>
            <div class="max-w-lg border-t border-white/25 pt-5">
                <p class="text-xs font-bold uppercase tracking-[0.1em] text-accent-400">Kolaborasi dari Bogor</p>
                <p class="mt-1 text-lg font-bold text-white">UMKM Kota &amp; Kabupaten Bogor <span class="text-accent-400">×</span> Kreator Jabodetabek</p>
            </div>
        </div>
    </aside>
</div>
</body>
</html>
