<x-layouts.public :title="$project->title">
    <div class="mx-auto max-w-page px-4 py-8 sm:px-6">
        <a href="{{ route('public.projects') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-bold text-forest-700 hover:underline">
            <x-icon name="arrow-left" class="size-4"/>Kembali ke Proyek Terbuka
        </a>

        <div class="mt-4 grid gap-8 lg:grid-cols-[1.6fr_1fr] lg:items-start">
            {{-- Kolom utama brief --}}
            <article class="space-y-6">
                <header class="border-b border-line pb-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $project->category->name }}</span>
                        <span class="rounded-md border border-line bg-white px-2.5 py-1 text-xs font-bold text-forest-900">{{ $project->work_mode->label() }}</span>
                        <x-status-pill :tone="$project->is_full ? 'warning' : 'success'" :label="$project->is_full ? 'Kuota Penuh' : 'Sisa '.$project->remaining_slots.' posisi'"/>
                    </div>
                    <h1 class="mt-3 text-3xl font-extrabold leading-tight text-forest-900 sm:text-4xl">{{ $project->title }}</h1>
                    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-600">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-forest-900">
                            <x-icon name="store" class="size-4 text-forest-700"/>{{ $project->umkmProfile->business_name }}
                        </span>
                        @if($project->umkmProfile->businessType)
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="tag" class="size-4 text-ink-600"/>{{ $project->umkmProfile->businessType->name }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="map-pin" class="size-4 text-forest-700"/>{{ $project->region?->name ?? $project->umkmProfile->region?->name }}
                        </span>
                    </div>
                </header>

                <section class="card p-6">
                    <h2 class="text-lg font-extrabold text-forest-900">Penjelasan kebutuhan proyek</h2>
                    <p class="mt-3 whitespace-pre-line text-base leading-relaxed text-forest-900">{{ $project->description }}</p>

                    <div class="mt-6 border-t border-line pt-5">
                        <h3 class="text-base font-extrabold text-forest-900">Hasil akhir yang diharapkan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-600">{{ $project->expected_output }}</p>
                    </div>
                </section>

                @if($project->attachments->isNotEmpty())
                    <section class="card p-6">
                        <h2 class="text-base font-extrabold text-forest-900">Berkas referensi ({{ $project->attachments->count() }})</h2>
                        <p class="mt-1 text-sm text-ink-600">Masuk sebagai kreator terdaftar untuk mengunduh lampiran referensi dari UMKM.</p>
                        <ul class="mt-3 divide-y divide-line rounded-xl border border-line bg-cream-50">
                            @foreach($project->attachments as $a)
                                <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                                    <span class="inline-flex min-w-0 items-center gap-2 font-semibold text-forest-900">
                                        <x-icon name="paperclip" class="size-4 shrink-0 text-forest-700"/>
                                        <span class="truncate">{{ $a->original_name }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs font-semibold text-ink-600">Lampiran</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </article>

            {{-- Panel aksi & detail anggaran --}}
            <aside class="space-y-4 lg:sticky lg:top-24">
                <div class="card overflow-hidden">
                    <div class="bg-forest-700 p-6 text-white">
                        <p class="text-xs font-bold uppercase tracking-wider text-mint-100">Anggaran tetap per talenta</p>
                        <p class="mt-1 text-3xl font-extrabold text-white tabular-nums">{{ rupiah($project->budget_per_talent) }}</p>
                        <p class="mt-1 text-sm text-mint-100">Kuota kebutuhan: {{ $project->talent_needed }} kreator · Tanpa tawar-menawar</p>
                    </div>

                    <div class="p-6">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-4 border-b border-line pb-2.5">
                                <dt class="text-ink-600">Sistem kerja</dt>
                                <dd class="font-bold text-forest-900">{{ $project->work_mode->label() }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-line pb-2.5">
                                <dt class="text-ink-600">Lokasi UMKM</dt>
                                <dd class="font-bold text-forest-900">{{ $project->region?->name ?? 'Bogor' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-line pb-2.5">
                                <dt class="text-ink-600">Batas melamar</dt>
                                <dd class="font-bold text-forest-900">{{ $project->apply_until?->translatedFormat('j M Y') ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-line pb-2.5">
                                <dt class="text-ink-600">Batas pengerjaan</dt>
                                <dd class="font-bold text-forest-900">{{ $project->deadline?->translatedFormat('j M Y') ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-ink-600">Pelamar masuk</dt>
                                <dd class="font-bold text-forest-900">{{ $project->applications_count }} orang</dd>
                            </div>
                        </dl>

                        <div class="mt-6 space-y-2.5 border-t border-line pt-5">
                            @auth
                                @if(auth()->user()->isTalent())
                                    <x-button :href="route('talent.projects.show', $project)" icon="send" class="w-full">Buka &amp; Lamar Proyek</x-button>
                                @else
                                    <x-button :href="auth()->user()->homeUrl()" variant="outline" class="w-full">Kembali ke Dashboard Anda</x-button>
                                @endif
                            @else
                                <x-button :href="route('register', ['peran' => 'talent'])" icon="user-round" class="w-full">Daftar Kreator untuk Melamar</x-button>
                                <a href="{{ route('login') }}" class="btn btn-outline w-full">Sudah punya akun? Masuk</a>
                            @endauth
                        </div>
                    </div>
                </div>

                <div class="card bg-cream-100/70 p-5 text-sm text-ink-600">
                    <p class="font-extrabold text-forest-900">Perlindungan kolaborasi</p>
                    <ul class="mt-2.5 space-y-2">
                        <li class="flex items-start gap-2">
                            <x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/>
                            <span>Dana pembayaran ditahan platform sebelum karya dikirim dan diterima.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="refresh-cw" class="mt-0.5 size-4 shrink-0 text-forest-700"/>
                            <span>Hak revisi terstruktur hingga {{ $maxRevisions }} kali agar ekspektasi jelas.</span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-14 border-t border-line pt-10">
                <div class="mb-5 flex items-end justify-between gap-3">
                    <h2 class="text-2xl font-extrabold text-forest-900">Proyek serupa lainnya</h2>
                    <a href="{{ route('public.projects', ['kategori' => $project->category->slug]) }}" class="text-sm font-bold text-forest-700 underline underline-offset-4">Lihat kategori {{ $project->category->name }}</a>
                </div>
                <div class="space-y-3">
                    @foreach($related as $rel)
                        <x-project-card :project="$rel" :href="route('public.projects.show', $rel)"/>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
