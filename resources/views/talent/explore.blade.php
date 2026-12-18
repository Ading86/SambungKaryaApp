@php
    $activeFilters = collect($filters)->filter();
    $hasFilter = $activeFilters->isNotEmpty();
    $f = fn ($k) => $filters[$k] ?? '';
    $check = $profile ? app(\App\Services\ProfileCompletenessService::class)->check($profile, auth()->user()) : ['percent' => 0, 'missing' => []];
@endphp
<x-layouts.public title="Jelajahi Proyek">
    <section class="border-b border-line bg-white">
        <div class="mx-auto max-w-page px-4 py-7 sm:px-6">
            @if($check['percent'] < 100)
                <div class="mb-6 flex flex-col gap-4 rounded-xl border border-accent-400/40 bg-cream-100 p-4 sm:flex-row sm:items-center sm:justify-between" role="status">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-accent-700"><x-icon name="user-round" class="size-5"/></span>
                            <div>
                                <p class="text-sm font-extrabold text-forest-900">Profil kreator baru {{ $check['percent'] }}% lengkap</p>
                                @if($check['missing'])
                                    <p class="text-xs font-medium text-ink-600">Lengkapi untuk membuka tombol lamar: {{ implode(', ', array_column($check['missing'], 'label')) }}.</p>
                                @endif
                            </div>
                        </div>
                        <div class="mt-2.5 h-2 max-w-md overflow-hidden rounded-full bg-white">
                            <div class="h-full rounded-full bg-accent-500" style="width: {{ $check['percent'] }}%"></div>
                        </div>
                    </div>
                    <x-button :href="Route::has('talent.profile') ? route('talent.profile') : '#'" variant="accent" size="sm" class="shrink-0">Lengkapi Profil</x-button>
                </div>
            @endif

            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-forest-900 sm:text-4xl">Jelajahi Proyek</h1>
                    <p class="mt-1 text-sm text-ink-600 sm:text-base">{{ $projects->total() }} peluang aktif dari UMKM Kota &amp; Kabupaten Bogor. Harga sudah ditentukan di awal.</p>
                </div>
                <form method="GET" role="search" class="flex w-full gap-2 md:max-w-md">
                    <label for="q" class="sr-only">Cari proyek</label>
                    <input id="q" name="q" value="{{ $f('q') }}" placeholder="Cari judul atau kebutuhan proyek..." class="field">
                    <button type="submit" class="btn btn-primary shrink-0" aria-label="Cari proyek"><x-icon name="search" class="size-4"/><span class="hidden sm:inline">Cari</span></button>
                </form>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-page px-4 py-8 sm:px-6" x-data="{ sheet: false }">
        <div class="grid gap-6 lg:grid-cols-[270px_1fr]">
            <div class="flex items-center justify-between gap-3 lg:hidden">
                <button type="button" @click="sheet = true" class="btn btn-outline btn-sm">
                    <x-icon name="sliders-horizontal" class="size-4"/>Filter Proyek
                    @if($hasFilter)<span class="rounded-full bg-forest-700 px-2 py-0.5 text-xs text-white">{{ $activeFilters->count() }}</span>@endif
                </button>
                @if($hasFilter)
                    <a href="{{ route('talent.explore') }}" class="text-sm font-bold text-forest-700 underline">Reset filter</a>
                @endif
            </div>

            <div x-show="sheet" x-cloak class="fixed inset-0 z-50 bg-forest-900/50 lg:hidden" @click="sheet = false" x-transition.opacity></div>
            <aside :class="sheet ? 'fixed inset-x-0 bottom-0 z-[60] max-h-[85vh] overflow-y-auto rounded-t-2xl border-t border-line bg-white p-5 shadow-lift' : 'hidden lg:block'"
                   class="card h-fit p-5 lg:sticky lg:top-24" aria-label="Filter proyek" x-trap.noscroll="sheet && window.innerWidth < 1024" @keydown.escape.window="sheet = false">
                <div class="mb-4 flex items-center justify-between border-b border-line pb-3 lg:hidden">
                    <h2 class="text-lg font-extrabold">Filter Proyek</h2>
                    <button type="button" @click="sheet = false" class="inline-flex size-11 items-center justify-center rounded-full hover:bg-mint-50" aria-label="Tutup filter"><x-icon name="x" class="size-5"/></button>
                </div>
                <form method="GET" class="space-y-4">
                    @if($f('q'))<input type="hidden" name="q" value="{{ $f('q') }}">@endif
                    <div>
                        <label class="field-label" for="kategori">Kategori keahlian</label>
                        <select id="kategori" name="kategori" class="field text-sm">
                            <option value="">Semua kategori</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->slug }}" @selected($f('kategori') === $c->slug)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="wilayah">Lokasi UMKM</label>
                        <select id="wilayah" name="wilayah" class="field text-sm">
                            <option value="">Kota &amp; Kab. Bogor</option>
                            @foreach($regions as $r)
                                <option value="{{ $r->slug }}" @selected($f('wilayah') === $r->slug)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="field-label" for="min">Anggaran min</label>
                            <input id="min" type="number" step="5000" min="0" name="min" value="{{ $f('min') }}" class="field text-sm" placeholder="50000">
                        </div>
                        <div>
                            <label class="field-label" for="max">Maks</label>
                            <input id="max" type="number" step="5000" min="0" name="max" value="{{ $f('max') }}" class="field text-sm" placeholder="1000000">
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="sebelum">Deadline sebelum</label>
                        <input id="sebelum" type="date" name="sebelum" value="{{ $f('sebelum') }}" class="field text-sm">
                    </div>
                    <label class="flex min-h-[44px] items-center gap-3 text-sm font-semibold text-forest-900">
                        <input type="checkbox" name="remote" value="1" @checked($f('remote')) class="size-5 rounded border-line text-forest-700 focus:ring-forest-700">Kerja jarak jauh (remote) saja
                    </label>
                    <div class="flex gap-2 pt-1">
                        <x-button type="submit" size="sm" class="flex-1">Terapkan Filter</x-button>
                        @if($hasFilter)<x-button :href="route('talent.explore')" variant="outline" size="sm">Reset</x-button>@endif
                    </div>
                </form>
            </aside>

            <section aria-label="Daftar proyek" class="space-y-3">
                @forelse($projects as $p)
                    <x-project-card :project="$p" :href="Route::has('talent.projects.show') ? route('talent.projects.show', $p->slug) : '#'"/>
                @empty
                    <x-empty-state icon="search" title="Belum ada proyek yang cocok" text="Ubah atau hapus filter yang aktif untuk melihat lebih banyak proyek.">
                        @if($hasFilter)<x-button :href="route('talent.explore')" variant="outline" size="sm">Hapus semua filter</x-button>@endif
                    </x-empty-state>
                @endforelse
                <div class="pt-2">{{ $projects->links() }}</div>
            </section>
        </div>
    </div>
</x-layouts.public>
