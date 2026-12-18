@php
    $lb = $items->map(fn ($i) => ['title' => $i->title, 'desc' => $i->description, 'year' => $i->year, 'client' => $i->client_name,
        'media' => $i->media->map(fn ($m) => ['type' => $m->type, 'url' => $m->url, 'embed' => $m->embed_url])->values()->all()])->values()->all();
    $links = collect($t->social_links ?? [])->filter();
@endphp
<x-layouts.public :title="$t->display_name">
    <div x-data="{ lb: @js($lb), open: null, m: 0, show(i) { this.open = i; this.m = 0; }, close() { this.open = null; }, get cur() { return this.open === null ? null : this.lb[this.open]; } }" @keydown.escape.window="close()">
        <section class="border-b border-line bg-mint-50">
            <div class="mx-auto max-w-page px-4 pt-5 sm:px-6">
                @if(! auth()->check() || ! auth()->user()->isTalent())
                    <a href="{{ route('public.creators') }}" class="inline-flex min-h-[40px] items-center gap-1.5 text-sm font-bold text-forest-700 hover:underline">
                        <x-icon name="arrow-left" class="size-4"/>Direktori Kreator
                    </a>
                @endif
            </div>
            <div class="mx-auto flex max-w-page flex-col items-center gap-6 px-4 pb-10 pt-4 text-center sm:flex-row sm:px-6 sm:text-left">
                <x-avatar :user="$t->user" :name="$t->display_name" size="size-28" class="border-4 border-white text-3xl shadow-card"/>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        <h1 class="text-3xl font-extrabold text-forest-900 sm:text-4xl">{{ $t->display_name }}</h1>
                        @if($t->user->isVerified())<x-status-pill tone="success" label="Terverifikasi"/>@endif
                        <x-status-pill :tone="$t->availability === 'open' ? 'success' : 'warning'" :label="$t->availability === 'open' ? 'Tersedia untuk proyek' : 'Sedang sibuk'"/>
                    </div>
                    @if($t->tagline)<p class="mt-1.5 text-base font-medium text-ink-600 sm:text-lg">{{ $t->tagline }}</p>@endif
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 text-sm font-semibold text-forest-900 sm:justify-start">
                        <span class="inline-flex items-center gap-1.5"><x-icon name="palette" class="size-4 text-forest-700"/>{{ $t->category?->name ?? 'Kategori belum dipilih' }}</span>
                        <span class="inline-flex items-center gap-1.5"><x-icon name="map-pin" class="size-4 text-forest-700"/>{{ $t->region?->name ?? 'Jabodetabek' }}</span>
                        <span class="inline-flex items-center gap-1.5 text-accent-700">
                            <x-icon name="star" class="size-4"/>{{ $avg ? number_format($avg, 1, ',', '.') : 'Belum ada rating' }}@if($count) <span class="font-medium text-ink-600">({{ $count }} ulasan)</span>@endif
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="mx-auto max-w-page px-4 py-10 sm:px-6">
            <div class="grid gap-8 lg:grid-cols-[1fr_300px]">
                <div class="space-y-10">
                    <section>
                        <h2 class="text-xl font-extrabold text-forest-900">Portofolio</h2>
                        @if($items->isEmpty())
                            <x-empty-state class="mt-4" icon="images" title="Belum ada karya diunggah"/>
                        @else
                            <ul class="mt-4 grid gap-4 sm:grid-cols-2 md:grid-cols-3">
                                @foreach($items as $i => $it)
                                    <li>
                                        <button type="button" @click="show({{ $i }})" class="card card-hover group block w-full overflow-hidden text-left" aria-label="Buka karya {{ $it->title }}">
                                            <img src="{{ $it->media->first()?->thumb_url ?? asset_image('fallback') }}" alt="{{ $it->title }}" width="400" height="300" loading="lazy" decoding="async" class="aspect-[4/3] w-full bg-mint-100 object-cover transition duration-200 group-hover:scale-[1.02]">
                                            <span class="block border-t border-line p-3.5">
                                                <span class="block truncate text-sm font-extrabold text-forest-900">{{ $it->title }}</span>
                                                <span class="mt-0.5 block text-xs text-ink-600">{{ $it->year }}</span>
                                            </span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <section>
                        <h2 class="text-xl font-extrabold text-forest-900">Ulasan UMKM</h2>
                        <div class="mt-4 space-y-3">
                            @forelse($reviews as $r)
                                <article class="card p-5">
                                    <p class="inline-flex items-center gap-1 font-bold text-accent-700"><x-icon name="star" class="size-4"/>{{ $r->rating }}/5</p>
                                    <p class="mt-1.5 text-sm leading-relaxed text-forest-900">{{ $r->body }}</p>
                                    <p class="mt-2 text-xs font-semibold text-ink-600">{{ $r->reviewer?->umkmProfile?->business_name ?? 'UMKM' }} · {{ $r->created_at->translatedFormat('j M Y') }}</p>
                                </article>
                            @empty
                                <x-empty-state icon="star" title="Belum ada ulasan"/>
                            @endforelse
                        </div>
                    </section>
                </div>

                <aside class="space-y-4">
                    @if($t->bio)<div class="card p-5"><h2 class="text-base font-extrabold">Tentang</h2><p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $t->bio }}</p></div>@endif
                    @if($t->skills)<div class="card p-5"><h2 class="text-base font-extrabold">Keahlian</h2><ul class="mt-3 flex flex-wrap gap-2">@foreach($t->skills as $s)<li class="rounded-md border border-mint-100 bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $s }}</li>@endforeach</ul></div>@endif
                    @if($links->isNotEmpty())<div class="card p-5"><h2 class="text-base font-extrabold">Tautan</h2><ul class="mt-2 divide-y divide-line">@foreach($links as $k => $u)<li><a href="{{ $u }}" rel="noopener nofollow" target="_blank" class="inline-flex min-h-[44px] w-full items-center gap-2 text-sm font-semibold text-forest-700 hover:underline"><x-icon name="external-link" class="size-4"/>{{ ucfirst($k) }}</a></li>@endforeach</ul></div>@endif
                </aside>
            </div>
        </div>

        {{-- Lightbox --}}
        <div x-show="open !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex items-center justify-center bg-forest-900/90 p-4" role="dialog" aria-modal="true" aria-label="Detail karya" x-trap.noscroll="open !== null">
            <button type="button" @click="close()" class="absolute right-4 top-4 inline-flex size-12 items-center justify-center rounded-full bg-white text-forest-900 shadow-lift" aria-label="Tutup"><x-icon name="x" class="size-5"/></button>
            <template x-if="cur">
                <div class="max-h-full w-full max-w-4xl overflow-y-auto rounded-2xl bg-white p-4 shadow-lift sm:p-6">
                    <div class="overflow-hidden rounded-xl bg-mint-100">
                        <template x-if="cur.media[m] && cur.media[m].type === 'image'"><img :src="cur.media[m].url" :alt="cur.title" decoding="async" class="mx-auto max-h-[60vh] w-auto object-contain"></template>
                        <template x-if="cur.media[m] && cur.media[m].type === 'video_link' && cur.media[m].embed"><iframe :src="cur.media[m].embed" class="aspect-video w-full" allowfullscreen loading="lazy" title="Video karya"></iframe></template>
                        <template x-if="cur.media[m] && ((cur.media[m].type === 'video_link' && !cur.media[m].embed) || cur.media[m].type === 'pdf')"><p class="p-10 text-center"><a :href="cur.media[m].url" target="_blank" rel="noopener" class="btn btn-primary">Buka berkas / tautan</a></p></template>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2" x-show="cur.media.length > 1"><button type="button" class="btn btn-outline btn-sm" @click="m = (m - 1 + cur.media.length) % cur.media.length">Sebelumnya</button><span class="text-sm text-ink-600" x-text="(m + 1) + ' / ' + cur.media.length"></span><button type="button" class="btn btn-outline btn-sm" @click="m = (m + 1) % cur.media.length">Berikutnya</button></div>
                    <h2 class="mt-4 text-xl font-extrabold" x-text="cur.title"></h2>
                    <p class="text-sm text-ink-600"><span x-text="cur.year"></span><span x-show="cur.client"> · untuk <span x-text="cur.client"></span></span></p>
                    <p class="mt-2 text-sm leading-relaxed text-ink-600" x-text="cur.desc"></p>
                </div>
            </template>
        </div>
    </div>
</x-layouts.public>
