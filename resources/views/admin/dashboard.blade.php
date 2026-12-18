<x-layouts.admin title="Dashboard">
    <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow mb-2">Ringkasan admin</p>
            <h1 class="page-title font-bold">Operasional platform</h1>
            <p class="mt-2 max-w-2xl text-base text-ink-600">Pantau pertumbuhan, antrean verifikasi, dan kesehatan transaksi SambungKarya.</p>
        </div>
        <form method="GET" x-data class="relative self-start sm:self-auto">
            <label for="periode" class="sr-only">Periode statistik</label>
            <x-icon name="calendar" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-600"/>
            <select id="periode" name="periode" @change="$el.form.submit()" class="field !min-h-[44px] !w-auto !rounded-control !border-line !bg-white !py-2 !pl-10 !pr-9 !text-sm font-bold">
                @foreach([7 => '7 Hari Terakhir', 30 => '30 Hari Terakhir', 90 => '90 Hari Terakhir'] as $d => $t)
                    <option value="{{ $d }}" @selected($days === $d)>{{ $t }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Strip metrik utama: 4 metrik pertumbuhan + pendapatan fee dalam satu ledger terbagi garis --}}
    <section aria-label="Statistik utama" class="card mt-8 grid divide-y divide-line overflow-hidden sm:grid-cols-2 sm:divide-x lg:grid-cols-5 lg:divide-y-0">
        @foreach($cards as $c)
            <x-stat-card :label="$c['label']" :value="$c['value']" :icon="$c['icon']" :tone="$c['tone']" :spark="$c['spark']" :growth="$c['growth']"/>
        @endforeach
        <div class="flex flex-col justify-between bg-cream-100/60 p-4 sm:col-span-2 sm:p-5 lg:col-span-1">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-ink-600">Pendapatan Fee (5%)</span>
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-accent-700 border border-accent-400/40"><x-icon name="wallet" class="size-4"/></span>
            </div>
            <div class="mt-2.5 flex items-end justify-between gap-2">
                <div>
                    <p class="text-xl font-bold leading-none tracking-tight text-forest-900 tabular-nums sm:text-2xl">{{ rupiah($revenue['total']) }}</p>
                    <a href="{{ route('admin.finance.index') }}" class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-forest-700 underline decoration-forest-700/40 underline-offset-4 hover:decoration-forest-700">
                        Kelola payout
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Prioritas operasional: antrean verifikasi + grafik pertumbuhan & sebaran --}}
    <section class="mt-8 grid gap-6 xl:grid-cols-[1.05fr_1.95fr] xl:items-start">
        {{-- Kolom kiri: Antrean verifikasi + Aksi cepat --}}
        <div class="space-y-5">
            <div class="card p-5">
                <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <x-icon name="shield-check" class="size-5 text-forest-700"/>Menunggu Verifikasi
                    </h2>
                    <a href="{{ route('admin.umkm.index', ['status' => 'pending']) }}" class="text-xs font-bold text-forest-700 underline underline-offset-4">
                        Semua antrean
                    </a>
                </div>
                <ul class="mt-3 space-y-3">
                    @forelse($pending as $u)
                        <li class="rounded-xl border border-line bg-cream-50 p-3.5">
                            <div class="flex items-start gap-3">
                                <x-avatar :user="$u" size="size-11" class="!rounded-lg"/>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-extrabold text-forest-900">{{ $u->displayName() }}</p>
                                            <p class="truncate text-xs text-ink-600">{{ $u->isUmkm() ? 'UMKM · '.($u->umkmProfile?->businessType?->name ?? '-') : 'Kreator · '.($u->talentProfile?->category?->name ?? 'Belum pilih kategori') }}</p>
                                            @if($u->isUmkm())
                                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-bold">
                                                    @if($u->umkmProfile?->googleMapsUrl())
                                                        <a href="{{ $u->umkmProfile->googleMapsUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-forest-700 hover:underline">
                                                            <x-icon name="map-pin" class="size-3"/>Titik Maps
                                                        </a>
                                                    @else
                                                        <span class="text-accent-700">Maps belum diisi</span>
                                                    @endif
                                                    @if($u->umkmProfile?->store_photo_path)
                                                        <a href="{{ route('admin.umkm.show', $u) }}" class="inline-flex items-center gap-1 text-forest-700 hover:underline">
                                                            <x-icon name="camera" class="size-3"/>Cek Foto &amp; Detail
                                                        </a>
                                                    @else
                                                        <span class="text-accent-700">Foto toko belum ada</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <x-status-pill tone="warning" label="Menunggu" class="shrink-0"/>
                                    </div>
                                    <div class="mt-3 flex flex-wrap justify-end gap-2">
                                        <x-reject-modal :user="$u"/>
                                        <form method="POST" action="{{ route('admin.users.approve', $u) }}">@csrf
                                            <button class="inline-flex min-h-[44px] items-center rounded-control bg-forest-700 px-4 text-sm font-bold text-white transition hover:bg-forest-600">Setujui</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li><x-empty-state icon="shield-check" title="Semua sudah terverifikasi" text="Tidak ada akun yang menunggu."/></li>
                    @endforelse
                </ul>
            </div>

            {{-- Laporan Kendala Aktif --}}
            <div class="card p-5">
                <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <x-icon name="triangle-alert" class="size-5 text-accent-700"/>Laporan Kendala Aktif
                    </h2>
                    <a href="{{ route('admin.reviews.index', ['tab' => 'laporan']) }}" class="text-xs font-bold text-forest-700 underline underline-offset-4">
                        Semua laporan
                    </a>
                </div>
                <ul class="mt-3 space-y-3">
                    @forelse($openReports as $rep)
                        @php $parties = $rep->parties(); $ev = $rep->evidence(); @endphp
                        <li class="rounded-xl border border-line bg-cream-50 p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-forest-900">{{ $rep->reason }}</p>
                                    <a href="{{ route('admin.projects.show', $rep->collaboration->project) }}" class="mt-0.5 block truncate text-xs font-semibold text-forest-700 hover:underline">
                                        Proyek: {{ $rep->collaboration->project->title }}
                                    </a>
                                </div>
                                <x-status-pill :tone="$rep->status === 'open' ? 'warning' : 'info'" :label="$rep->status === 'open' ? 'Baru' : 'Ditinjau'" class="shrink-0"/>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-bold">
                                @if($ev['is_overdue'])
                                    <span class="rounded bg-danger-soft px-2 py-0.5 text-danger">Lewat deadline {{ $ev['overdue_days'] }} hari</span>
                                @endif
                                <span class="rounded bg-white px-2 py-0.5 text-ink-600 border border-line">{{ $ev['submissions_count'] }}x pengiriman hasil</span>
                                <span class="rounded bg-white px-2 py-0.5 text-ink-600 border border-line">Revisi: {{ $ev['revision_count'] }}x</span>
                            </div>

                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                <div class="rounded-lg border border-line bg-white p-2.5 text-xs">
                                    <p class="font-bold uppercase tracking-wider text-accent-700">Pelapor ({{ $parties['reporter']['role'] }})</p>
                                    @if($parties['reporter']['url'])
                                        <a href="{{ $parties['reporter']['url'] }}" class="mt-0.5 block truncate font-extrabold text-forest-900 hover:underline">{{ $parties['reporter']['name'] }}</a>
                                    @else
                                        <p class="mt-0.5 truncate font-extrabold text-forest-900">{{ $parties['reporter']['name'] }}</p>
                                    @endif
                                    <p class="truncate text-ink-600">{{ $parties['reporter']['email'] }}</p>
                                    @if($parties['reporter']['wa_url'])
                                        <a href="{{ $parties['reporter']['wa_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 inline-flex items-center gap-1 font-bold text-forest-700 hover:underline">
                                            <x-icon name="message-circle" class="size-3.5"/>Hubungi WA
                                        </a>
                                    @endif
                                </div>
                                <div class="rounded-lg border border-line bg-white p-2.5 text-xs">
                                    <p class="font-bold uppercase tracking-wider text-forest-700">{{ $parties['counterparty']['role'] }} Terkait</p>
                                    @if($parties['counterparty']['url'])
                                        <a href="{{ $parties['counterparty']['url'] }}" class="mt-0.5 block truncate font-extrabold text-forest-900 hover:underline">{{ $parties['counterparty']['name'] }}</a>
                                    @else
                                        <p class="mt-0.5 truncate font-extrabold text-forest-900">{{ $parties['counterparty']['name'] }}</p>
                                    @endif
                                    <p class="truncate text-ink-600">{{ $parties['counterparty']['email'] }}</p>
                                    @if($parties['counterparty']['wa_url'])
                                        <a href="{{ $parties['counterparty']['wa_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 inline-flex items-center gap-1 font-bold text-forest-700 hover:underline">
                                            <x-icon name="message-circle" class="size-3.5"/>Hubungi WA
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-2.5 flex items-center justify-between gap-2 text-xs">
                                <time class="font-medium text-ink-600" datetime="{{ $rep->created_at->toIso8601String() }}">{{ $rep->created_at->diffForHumans() }}</time>
                                <a href="{{ route('admin.reviews.index', ['tab' => 'laporan']) }}" class="inline-flex min-h-[44px] items-center rounded-control border border-line bg-white px-3 font-bold text-forest-900 hover:bg-mint-50">Tangani</a>
                            </div>
                        </li>
                    @empty
                        <li><x-empty-state icon="circle-check" title="Tidak ada kendala aktif" text="Semua laporan kolaborasi sudah ditangani."/></li>
                    @endforelse
                </ul>
            </div>

            <div class="card p-5">
                <h2 class="flex items-center gap-2 text-base font-bold">
                    <x-icon name="layout-grid" class="size-5 text-forest-700"/>Aksi Cepat Operasional
                </h2>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach([
                        ['admin.umkm.create','Tambah UMKM','store'],
                        ['admin.creators.create','Tambah Kreator','user-round'],
                        ['admin.projects.index','Kelola Proyek','briefcase'],
                        ['admin.reviews.index','Laporan & Ulasan','file-text'],
                    ] as [$r,$t,$i])
                        <a href="{{ Route::has($r) ? route($r) : '#' }}" class="flex min-h-[44px] items-center gap-2.5 rounded-lg border border-line bg-cream-50 px-3 text-sm font-bold text-forest-900 transition hover:border-forest-700/40 hover:bg-mint-50">
                            <x-icon :name="$i" class="size-4 shrink-0 text-forest-700"/>
                            <span class="truncate">{{ $t }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Kolom kanan: Grafik tren + sebaran wilayah --}}
        <div class="space-y-5">
            <div class="card p-5 sm:p-6" x-data="trendChart(@js($trend['labels']), @js($trend['sets']), 'pengguna')">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-base font-bold sm:text-lg">
                        <x-icon name="chart-column" class="size-5 text-forest-700"/>Pertumbuhan aktivitas ({{ $days }} hari terakhir)
                    </h2>
                    <div role="tablist" aria-label="Jenis tren" class="inline-flex rounded-lg border border-line bg-cream-50 p-1 text-xs font-bold">
                        @foreach(['pengguna' => 'Pengguna', 'proyek' => 'Proyek', 'kolaborasi' => 'Kolaborasi'] as $k => $t)
                            <button type="button" role="tab" :aria-selected="tab === '{{ $k }}'" @click="tab = '{{ $k }}'"
                                    :class="tab === '{{ $k }}' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'"
                                    class="min-h-[44px] rounded-md px-3.5 transition">{{ $t }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="mt-3 flex justify-end gap-5 text-xs font-semibold text-forest-900 sm:text-sm">
                    <template x-for="s in series" :key="s.id">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2.5 rounded-full" :class="s.dot"></span>
                            <span x-text="s.name"></span>
                        </span>
                    </template>
                </div>

                <div class="relative mt-2"
                     @mouseover="if ($event.target?.dataset?.idx !== undefined) hoverIdx = Number($event.target.dataset.idx)"
                     @mouseleave="hoverIdx = null">
                    <svg viewBox="0 0 720 256" class="h-auto w-full" role="img" aria-label="Grafik tren aktivitas" x-html="svgHtml"></svg>

                    <div x-show="hoverIdx !== null" x-cloak class="card-elevated pointer-events-none absolute right-2 top-2 px-3 py-2 text-xs">
                        <p class="font-bold text-forest-900" x-text="hoverIdx !== null ? (labels[hoverIdx] || '').replace('|', ' ') : ''"></p>
                        <template x-for="s in series" :key="'tt-'+s.id">
                            <p class="mt-0.5 flex items-center gap-1.5 text-ink-600">
                                <span class="size-2 rounded-full" :class="s.dot"></span>
                                <span x-text="s.name"></span>:
                                <span class="font-extrabold text-forest-900" x-text="hoverIdx !== null && s.pts[hoverIdx] ? s.pts[hoverIdx][2].toLocaleString('id-ID') : 0"></span>
                            </p>
                        </template>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                {{-- Distribusi wilayah --}}
                <div class="card p-5" x-data="{ dist: 'all' }">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <x-icon name="map-pin" class="size-5 text-forest-700"/>Sebaran Wilayah
                        </h2>
                        <div class="inline-flex rounded-lg border border-line bg-cream-50 p-0.5 text-xs font-bold">
                            <button type="button" @click="dist = 'all'" :class="dist === 'all' ? 'bg-forest-700 text-white' : 'text-ink-600'" class="min-h-[44px] rounded-md px-2.5 transition">Semua</button>
                            <button type="button" @click="dist = 'umkm'" :class="dist === 'umkm' ? 'bg-forest-700 text-white' : 'text-ink-600'" class="min-h-[44px] rounded-md px-2.5 transition">UMKM</button>
                            <button type="button" @click="dist = 'talent'" :class="dist === 'talent' ? 'bg-forest-700 text-white' : 'text-ink-600'" class="min-h-[44px] rounded-md px-2.5 transition">Kreator</button>
                        </div>
                    </div>

                    <div class="mt-4" x-show="dist === 'all'">
                        <x-donut :items="$userRegions" title="Distribusi pengguna per wilayah"/>
                    </div>
                    <div class="mt-4" x-show="dist === 'umkm'" x-cloak>
                        <x-donut :items="$umkmDistribution" title="Sebaran UMKM per wilayah"/>
                    </div>
                    <div class="mt-4" x-show="dist === 'talent'" x-cloak>
                        <x-donut :items="$talentOrigins" title="Asal kreator per wilayah"/>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-line pt-3 text-xs">
                        <span class="font-semibold text-ink-600">Kota/Kab. Bogor &amp; Jabodetabek</span>
                        <a href="{{ route('admin.regions.index') }}" class="font-bold text-forest-700 underline underline-offset-4">Kelola wilayah</a>
                    </div>
                </div>

                {{-- Aktivitas terbaru --}}
                <div class="card p-5">
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <x-icon name="history" class="size-5 text-forest-700"/>Aktivitas Terbaru
                        </h2>
                        <a href="{{ route('admin.audit.index') }}" class="text-xs font-bold text-forest-700 underline underline-offset-4">Audit lengkap</a>
                    </div>
                    <ul class="mt-2 divide-y divide-line">
                        @forelse($activities as $a)
                            <li class="flex items-center gap-3 py-3">
                                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg {{ $a['tone'] === 'accent' ? 'bg-cream-100 text-accent-700' : 'bg-mint-50 text-forest-700' }}">
                                    <x-icon :name="$a['icon']" class="size-4"/>
                                </span>
                                <p class="min-w-0 flex-1 text-sm leading-snug text-forest-900">{{ $a['text'] }}</p>
                                <time class="shrink-0 text-xs font-medium text-ink-600" datetime="{{ $a['at']->toIso8601String() }}">{{ $a['at']->diffForHumans(short: true) }}</time>
                            </li>
                        @empty
                            <li class="py-6"><x-empty-state icon="history" title="Belum ada aktivitas"/></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </section>
</x-layouts.admin>
