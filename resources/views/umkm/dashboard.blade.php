<x-layouts.umkm title="Beranda">
    {{-- Header workbench dengan ringkasan angka usaha --}}
    <div class="flex flex-col gap-4 border-b border-line pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <h1 class="text-2xl font-extrabold sm:text-3xl">Halo, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-ink-600 sm:text-base">{{ $profile->business_name }} · Pantau pelamar masuk, tenggat pekerjaan, dan pembayaran proyek Anda.</p>
        </div>

        <dl class="grid shrink-0 grid-cols-2 divide-x divide-line rounded-xl border border-line bg-white">
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs font-semibold text-ink-600">Proyek berjalan</dt>
                <dd class="mt-0.5 text-xl font-extrabold text-forest-900 tabular-nums sm:text-2xl">{{ $numbers['running'] }}</dd>
            </div>
            <div class="px-4 py-3 sm:px-5">
                <dt class="text-xs font-semibold text-ink-600">Total dibayarkan</dt>
                <dd class="mt-0.5 text-xl font-extrabold text-forest-900 tabular-nums sm:text-2xl">{{ rupiah($numbers['paid']) }}</dd>
            </div>
        </dl>
    </div>

    {{-- Jalur prioritas hari ini: satu panel terbagi garis --}}
    <section class="mt-6" aria-labelledby="perlu-tindakan">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h2 id="perlu-tindakan" class="text-base font-extrabold text-forest-900 sm:text-lg">Antrean keputusan hari ini</h2>
        </div>
        <div class="card grid divide-y divide-line overflow-hidden md:grid-cols-3 md:divide-x md:divide-y-0">
            @foreach([
                ['Pelamar baru menunggu', $actions['applicants'], 'users', 'Tinjau pelamar', 'umkm.applicants.index'],
                ['Hasil perlu dikonfirmasi', $actions['to_confirm'], 'file-check', 'Periksa hasil', 'umkm.collaborations.index'],
                ['Pembayaran tertunda', $actions['to_pay'], 'wallet', 'Bayar sekarang', 'umkm.payments.index'],
            ] as [$t, $n, $i, $btn, $r])
                <div class="flex flex-col justify-between gap-4 p-5 {{ $n > 0 ? 'bg-cream-100/70' : 'bg-white' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-forest-900">{{ $t }}</p>
                            <p class="mt-1 text-3xl font-extrabold leading-none text-forest-900 tabular-nums" data-count="{{ $n }}">{{ $n }}</p>
                        </div>
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg {{ $n ? 'bg-white text-accent-700 border border-accent-400/40' : 'bg-mint-50 text-forest-700' }}">
                            <x-icon :name="$i" class="size-5"/>
                        </span>
                    </div>
                    <div>
                        @if($n)
                            <x-button :href="Route::has($r) ? route($r) : '#'" :variant="$loop->last ? 'accent' : 'outline'" size="sm" class="w-full justify-between !bg-white">{{ $btn }}<x-icon name="chevron-right" class="size-4"/></x-button>
                        @else
                            <p class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-600">
                                <x-icon name="circle-check" class="size-4 text-forest-700"/>Tidak ada antrean
                            </p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Grid kerja utama: daftar proyek aktif (kiri) + panduan cepat (kanan) --}}
    <div class="mt-8 grid gap-6 lg:grid-cols-[1.65fr_1fr] lg:items-start">
        <section aria-labelledby="proyek-aktif">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="proyek-aktif" class="text-base font-extrabold text-forest-900 sm:text-lg">Proyek yang sedang berjalan</h2>
                <a href="{{ Route::has('umkm.projects.index') ? route('umkm.projects.index') : '#' }}" class="inline-flex min-h-[44px] items-center text-sm font-bold text-forest-700 underline decoration-forest-700/40 underline-offset-4 hover:decoration-forest-700">Semua proyek</a>
            </div>

            <div class="space-y-3">
                @forelse($active as $p)
                    @php $pct = $p->total_collabs ? round($p->done_collabs / $p->total_collabs * 100) : 0; @endphp
                    <article class="card p-5 transition hover:border-forest-700/35">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $p->category->name }}</span>
                                    <x-status-pill :tone="$p->status->value === 'in_progress' ? 'info' : 'success'" :label="$p->status->label()"/>
                                </div>
                                <h3 class="mt-2.5 text-lg font-extrabold text-forest-900">
                                    <a href="{{ route('umkm.projects.show', $p) }}" class="hover:underline">{{ $p->title }}</a>
                                </h3>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-4">
                            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-mint-100" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres proyek">
                                <div class="h-full rounded-full bg-forest-700 transition-all" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-sm font-extrabold text-forest-900 tabular-nums">{{ $pct }}%</span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3 text-sm">
                            <span class="text-ink-600">{{ $p->accepted_count }}/{{ $p->talent_needed }} talenta dipilih · {{ $p->applicants_count }} pelamar menunggu</span>
                            <x-button :href="route('umkm.projects.applicants', $p)" variant="outline" size="sm">Kelola pelamar</x-button>
                        </div>
                    </article>
                @empty
                    <x-empty-state icon="briefcase" title="Belum ada proyek berjalan" text="Tulis kebutuhan usaha Anda. Kreator dari Jabodetabek akan segera melamar.">
                        <x-button :href="Route::has('umkm.projects.create') ? route('umkm.projects.create') : '#'" icon="plus">Buat Proyek Pertama</x-button>
                    </x-empty-state>
                @endforelse
            </div>
        </section>

        <aside class="space-y-4 lg:sticky lg:top-24" aria-label="Panduan cepat UMKM">
            <div class="card p-5">
                <h2 class="text-base font-extrabold text-forest-900">Mulai kebutuhan baru</h2>
                <p class="mt-1 text-sm text-ink-600">Tentukan anggaran sendiri dan pilih kreator berdasarkan portofolio nyata.</p>
                <div class="mt-4">
                    <x-button :href="Route::has('umkm.projects.create') ? route('umkm.projects.create') : '#'" icon="plus" class="w-full">Buat Proyek Baru</x-button>
                </div>
                <ul class="mt-5 space-y-2.5 border-t border-line pt-4 text-sm text-ink-600">
                    <li class="flex items-start gap-2.5">
                        <x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/>
                        <span>Dana proyek ditahan aman sampai Anda menerima hasil kerja.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="refresh-cw" class="mt-0.5 size-4 shrink-0 text-forest-700"/>
                        <span>Hak hingga 2 kali revisi untuk setiap kolaborasi.</span>
                    </li>
                </ul>
            </div>
        </aside>
    </div>
</x-layouts.umkm>
