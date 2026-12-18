@php
    $closed = ! $project->acceptsApplications();
    $loc = $project->work_mode->value === 'remote' ? 'Jarak jauh (bisa dari mana saja)' : 'Pengerjaan di '.($project->region?->name ?? 'Bogor');
@endphp
<x-layouts.public :title="$project->title">
    <div class="mx-auto max-w-page px-4 py-8 sm:px-6">
        <a href="{{ route('talent.explore') }}" class="link-arrow !min-h-0 !no-underline"><x-icon name="arrow-left" class="size-4"/>Kembali ke jelajah proyek</a>

        <div class="mt-5 grid gap-8 lg:grid-cols-[1fr_360px]">
            <article class="min-w-0 space-y-6">
                <div class="card p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                        <span class="rounded-md bg-mint-50 px-2.5 py-1 text-forest-700">{{ $project->category->name }}</span>
                        <span class="text-ink-600">{{ $project->work_mode->label() }}</span>
                    </div>
                    <h1 class="mt-3 text-2xl font-extrabold text-forest-900 sm:text-3xl">{{ $project->title }}</h1>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm font-semibold text-ink-600">
                        <span class="inline-flex items-center gap-1.5"><x-icon name="store" class="size-4 text-forest-700"/>{{ $project->umkmProfile->business_name }}</span>
                        <span class="inline-flex items-center gap-1.5"><x-icon name="map-pin" class="size-4 text-forest-700"/>{{ $loc }}</span>
                    </p>

                    <div class="mt-6 space-y-6 border-t border-line pt-6">
                        <section>
                            <h2 class="text-lg font-extrabold text-forest-900">Kebutuhan proyek</h2>
                            <p class="mt-2 whitespace-pre-line text-base leading-relaxed text-ink-600">{{ $project->description }}</p>
                        </section>
                        <section class="border-t border-line pt-5">
                            <h2 class="text-lg font-extrabold text-forest-900">Hasil yang diharapkan</h2>
                            <p class="mt-2 whitespace-pre-line text-base leading-relaxed text-ink-600">{{ $project->expected_output }}</p>
                        </section>
                        @if($project->attachments->isNotEmpty())
                            <section class="border-t border-line pt-5">
                                <h2 class="text-lg font-extrabold text-forest-900">Lampiran referensi</h2>
                                <ul class="mt-2 divide-y divide-line rounded-xl border border-line">
                                    @foreach($project->attachments as $a)
                                        <li>
                                            <a href="{{ route('attachments.show', $a) }}" class="flex min-h-[44px] items-center gap-2.5 px-4 text-sm font-semibold text-forest-700 hover:bg-mint-50 hover:underline">
                                                <x-icon name="paperclip" class="size-4 shrink-0"/>{{ $a->original_name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                </div>

                <section id="lamar" class="card scroll-mt-24 p-6 sm:p-8" aria-labelledby="judul-lamar">
                    <h2 id="judul-lamar" class="text-xl font-extrabold text-forest-900">Lamar proyek ini</h2>
                    @if($myApplication)
                        <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl border border-line bg-cream-50 p-4 text-sm font-semibold">
                            <span>Status lamaran Anda:</span>
                            <x-status-pill :tone="status_tone($myApplication->status->value)" :label="$myApplication->status->label()"/>
                        </div>
                    @elseif($closed)
                        <p class="mt-3 text-sm text-ink-600">Lamaran untuk proyek ini sudah ditutup atau seluruh posisinya telah terisi.</p>
                    @elseif($categoryMismatch)
                        <p class="mt-3 rounded-xl border border-accent-400/40 bg-cream-100 p-4 text-sm font-semibold text-accent-700">
                            Proyek ini mencari kategori {{ $project->category->name }}. Kategori utama profil Anda berbeda sehingga belum dapat melamar.
                        </p>
                    @elseif(! $check['can_apply'])
                        <div class="mt-4 rounded-xl border border-accent-400/40 bg-cream-100 p-4">
                            <p class="flex items-center gap-2 text-sm font-extrabold text-accent-700">
                                <x-icon name="lock" class="size-4"/>Lengkapi syarat berikut untuk membuka tombol lamar:
                            </p>
                            <ul class="mt-2 space-y-1">
                                @foreach($check['missing'] as $m)
                                    <li>
                                        <a href="{{ Route::has($m['route']) ? route($m['route']) : '#' }}" class="inline-flex min-h-[44px] items-center gap-2 text-sm font-bold text-forest-700 underline">
                                            <x-icon name="circle-alert" class="size-4"/>{{ ucfirst($m['label']) }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" disabled class="btn btn-primary mt-4">Lamar proyek ini</button>
                    @else
                        <form method="POST" action="{{ route('talent.projects.apply', $project) }}" class="mt-4 space-y-5">
                            @csrf
                            @error('profile')<p class="rounded-xl bg-danger-soft p-3 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
                            <div class="rounded-xl border border-mint-100 bg-mint-50 p-3.5 text-sm font-semibold text-forest-900">
                                Anggaran {{ rupiah($split['amount']) }} · Potongan platform {{ $split['percent'] }}% ({{ rupiah($split['fee']) }}) · Kamu terima <span class="font-extrabold text-forest-700">{{ rupiah($split['net']) }}</span>
                            </div>
                            <div>
                                <label for="message" class="field-label">Pesan perkenalan</label>
                                <textarea id="message" name="message" rows="5" required minlength="30" maxlength="1500" class="field" placeholder="Ceritakan pengalaman relevan dan pendekatan Anda untuk proyek ini...">{{ old('message') }}</textarea>
                                <p class="field-hint">Minimal 30 karakter. Anggaran sudah ditetapkan UMKM, jadi Anda tidak perlu mengajukan penawaran harga.</p>
                                @error('message')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <fieldset>
                                <legend class="field-label">Pilih karya portofolio untuk dilampirkan (maks. 5)</legend>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    @foreach($portfolio as $item)
                                        <label class="cursor-pointer">
                                            <input type="checkbox" name="portfolio_item_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, old('portfolio_item_ids', []))) class="peer sr-only">
                                            <span class="block overflow-hidden rounded-xl border-2 border-line bg-white transition peer-checked:border-forest-700 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500">
                                                <img src="{{ $item->media->first()?->url ?? asset_image('fallback') }}" alt="{{ $item->title }}" width="320" height="240" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover">
                                                <span class="block truncate p-2.5 text-xs font-bold text-forest-900">{{ $item->title }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('portfolio_item_ids')<p class="field-error">{{ $message }}</p>@enderror
                            </fieldset>
                            <x-button type="submit">Kirim Lamaran</x-button>
                        </form>
                    @endif
                </section>
            </article>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="card-elevated overflow-hidden">
                    <div class="border-b border-line bg-mint-50 p-6">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Anggaran per talenta</p>
                        <p class="mt-1 text-3xl font-extrabold text-forest-900 tabular-nums">{{ rupiah($split['amount']) }}</p>
                        <p class="mt-2 text-xs font-semibold text-forest-900">
                            Potongan {{ $split['percent'] }}% ({{ rupiah($split['fee']) }}) · Bersih diterima <span class="font-extrabold text-forest-700">{{ rupiah($split['net']) }}</span>
                        </p>
                    </div>
                    <div class="p-6">
                        <dl class="divide-y divide-line text-sm">
                            <div class="flex justify-between py-2.5 first:pt-0"><dt class="text-ink-600">Posisi tersisa</dt><dd class="font-bold text-forest-900 tabular-nums">{{ $project->remaining_slots }} dari {{ $project->talent_needed }}</dd></div>
                            <div class="flex justify-between py-2.5"><dt class="text-ink-600">Batas melamar</dt><dd class="font-bold text-forest-900">{{ $project->apply_until?->translatedFormat('j M Y') }}</dd></div>
                            <div class="flex justify-between py-2.5"><dt class="text-ink-600">Batas hasil kerja</dt><dd class="font-bold text-forest-900">{{ $project->deadline?->translatedFormat('j M Y') }}</dd></div>
                            <div class="flex justify-between gap-3 py-2.5 last:pb-0"><dt class="text-ink-600">Lokasi</dt><dd class="text-right font-bold text-forest-900">{{ $loc }}</dd></div>
                        </dl>
                        @if(! $myApplication && ! $closed)
                            <a href="#lamar" class="btn btn-primary mt-5 w-full">{{ $check['can_apply'] && ! $categoryMismatch ? 'Lamar Proyek Ini' : 'Lihat Syarat Melamar' }}</a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.public>
