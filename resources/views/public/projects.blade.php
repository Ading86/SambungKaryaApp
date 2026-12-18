<x-layouts.public title="Proyek Terbuka dari UMKM Bogor">
    <section class="border-b border-line bg-cream-100/60">
        <div class="mx-auto max-w-page px-4 py-10 sm:px-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="page-title font-bold">Proyek terbuka dari UMKM Bogor</h1>
                    <p class="mt-2.5 text-base leading-relaxed text-ink-600">
                        Jelajahi brief kebutuhan desain, konten sosial media, hingga editing video. Setiap proyek sudah mencantumkan anggaran per talenta dan tenggat pengerjaan secara terbuka.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-xl border border-line bg-white px-4 py-2.5">
                        <p class="text-xs font-semibold text-ink-600">Lowongan dibuka</p>
                        <p class="text-xl font-extrabold text-forest-900 tabular-nums">{{ number_format($totalOpen, 0, ',', '.') }} proyek</p>
                    </div>
                    @guest
                        <x-button :href="route('register', ['peran' => 'talent'])" icon="user-round">Daftar &amp; Lamar</x-button>
                    @endguest
                </div>
            </div>

            {{-- Filter bar --}}
            <form method="GET" action="{{ route('public.projects') }}" class="card mt-7 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-12" role="search">
                <div class="relative lg:col-span-4">
                    <label for="fp-q" class="sr-only">Cari kata kunci proyek</label>
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-600"/>
                    <input id="fp-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari logo, reels, kemasan produk..." class="field !py-2.5 !pl-10 !text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label for="fp-kat" class="sr-only">Kategori keahlian</label>
                    <select id="fp-kat" name="kategori" class="field !py-2.5 !text-sm">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(($filters['kategori'] ?? '') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="fp-wil" class="sr-only">Wilayah UMKM</label>
                    <select id="fp-wil" name="wilayah" class="field !py-2.5 !text-sm">
                        <option value="">Kota &amp; Kab. Bogor</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->slug }}" @selected(($filters['wilayah'] ?? '') === $r->slug)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="fp-mode" class="sr-only">Cara pengerjaan</label>
                    <select id="fp-mode" name="mode" class="field !py-2.5 !text-sm">
                        <option value="">Semua sistem kerja</option>
                        <option value="remote" @selected(($filters['mode'] ?? '') === 'remote')>Jarak jauh</option>
                        <option value="onsite" @selected(($filters['mode'] ?? '') === 'onsite')>Di lokasi</option>
                        <option value="hybrid" @selected(($filters['mode'] ?? '') === 'hybrid')>Campuran</option>
                    </select>
                </div>
                <div class="flex gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                    <button type="submit" class="btn btn-primary btn-sm w-full lg:w-auto">Cari</button>
                </div>
            </form>

            {{-- Quick category filter pills --}}
            <nav aria-label="Filter kategori proyek" class="mt-4 flex flex-wrap items-center gap-2">
                <a href="{{ route('public.projects') }}"
                   @class(['inline-flex min-h-[44px] shrink-0 items-center rounded-control border px-3.5 text-sm font-bold transition-colors', 'border-forest-700 bg-forest-700 text-white' => empty($filters['kategori']), 'border-line bg-white text-forest-900 hover:bg-mint-50' => !empty($filters['kategori'])])>
                    Semua Kategori
                </a>
                @foreach($categories as $c)
                    @php $activeCat = ($filters['kategori'] ?? '') === $c->slug; @endphp
                    <a href="{{ route('public.projects', array_merge(request()->except('page'), ['kategori' => $c->slug])) }}"
                       @class(['inline-flex min-h-[44px] shrink-0 items-center gap-1.5 rounded-control border px-3.5 text-sm font-bold transition-colors', 'border-forest-700 bg-forest-700 text-white' => $activeCat, 'border-line bg-white text-forest-900 hover:bg-mint-50' => ! $activeCat])>
                        <x-icon :name="$c->icon" class="size-3.5"/>{{ $c->name }}
                    </a>
                @endforeach
                @if(collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('public.projects') }}" class="ml-auto inline-flex min-h-[44px] shrink-0 items-center px-2 text-sm font-bold text-accent-700 underline underline-offset-4">Reset filter</a>
                @endif
            </nav>
        </div>
    </section>

    <section class="mx-auto max-w-page px-4 py-10 sm:px-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 text-sm text-ink-600">
            <p>Menampilkan <span class="font-bold text-forest-900">{{ $projects->count() }}</span> dari <span class="font-bold text-forest-900">{{ $projects->total() }}</span> proyek terbuka</p>
            <a href="{{ route('public.how') }}" class="font-bold text-forest-700 underline underline-offset-4">Pelajari sistem pembayaran &amp; revisi</a>
        </div>

        <div class="space-y-3">
            @forelse($projects as $p)
                <x-project-card :project="$p" :href="route('public.projects.show', $p)"/>
            @empty
                <x-empty-state icon="briefcase" title="Tidak ada proyek yang sesuai" text="Coba ubah kata kunci atau pilih kategori lain untuk melihat brief yang sedang dibuka.">
                    <x-button :href="route('public.projects')" variant="outline" size="sm">Tampilkan semua proyek</x-button>
                </x-empty-state>
            @endforelse
        </div>

        <div class="mt-8">{{ $projects->links() }}</div>
    </section>
</x-layouts.public>
