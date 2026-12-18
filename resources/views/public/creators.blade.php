<x-layouts.public title="Direktori Kreator Jabodetabek">
    <section class="border-b border-line bg-cream-100/60">
        <div class="mx-auto max-w-page px-4 py-10 sm:px-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-3xl font-extrabold leading-tight text-forest-900 sm:text-4xl">Direktori kreator Jabodetabek</h1>
                    <p class="mt-2.5 text-base leading-relaxed text-ink-600">
                        Telusuri profil, pengalaman, ulasan nyata UMKM, dan contoh portofolio desainer grafis, content creator, serta editor video yang terdaftar di SambungKarya.
                    </p>
                </div>
                @guest
                    <x-button :href="route('register', ['peran' => 'umkm'])" icon="store">Daftar UMKM untuk Merekrut</x-button>
                @endguest
            </div>

            <form method="GET" action="{{ route('public.creators') }}" class="card mt-7 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-12" role="search">
                <div class="relative lg:col-span-5">
                    <label for="fc-q" class="sr-only">Cari kreator atau keahlian</label>
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-600"/>
                    <input id="fc-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama kreator, spesialisasi, atau bio..." class="field !py-2.5 !pl-10 !text-sm">
                </div>
                <div class="lg:col-span-3">
                    <label for="fc-kat" class="sr-only">Kategori keahlian</label>
                    <select id="fc-kat" name="kategori" class="field !py-2.5 !text-sm">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" @selected(($filters['kategori'] ?? '') === $c->slug)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label for="fc-wil" class="sr-only">Domisili kreator</label>
                    <select id="fc-wil" name="wilayah" class="field !py-2.5 !text-sm">
                        <option value="">Seluruh Jabodetabek</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->slug }}" @selected(($filters['wilayah'] ?? '') === $r->slug)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                    <button type="submit" class="btn btn-primary btn-sm w-full lg:w-auto">Cari</button>
                </div>
            </form>

            @if(collect($filters)->filter()->isNotEmpty())
                <div class="mt-3 flex justify-end">
                    <a href="{{ route('public.creators') }}" class="text-xs font-bold text-accent-700 underline underline-offset-4">Reset pencarian kreator</a>
                </div>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-page px-4 py-10 sm:px-6">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($talents as $t)
                @php $thumbs = $t->portfolioItems->take(3); @endphp
                <article class="card flex flex-col justify-between p-5 transition-colors hover:border-forest-700/40">
                    <div>
                        <div class="flex items-start gap-3.5">
                            <x-avatar :user="$t->user" :name="$t->display_name" size="size-14" class="shrink-0 text-lg"/>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-md bg-mint-50 px-2 py-0.5 text-xs font-bold text-forest-700">{{ $t->category?->name ?? 'Kreator' }}</span>
                                    @if($t->avg_rating)
                                        <span class="inline-flex items-center gap-1 text-xs font-extrabold text-accent-700">
                                            <x-icon name="star" class="size-3.5"/>{{ number_format($t->avg_rating, 1, ',', '.') }}
                                            <span class="font-medium text-ink-600">({{ $t->reviews_count }})</span>
                                        </span>
                                    @else
                                        <span class="text-xs font-semibold text-ink-600">Talenta baru</span>
                                    @endif
                                </div>
                                <h2 class="mt-1.5 truncate text-lg font-extrabold text-forest-900">
                                    <a href="{{ route('talent.public', $t->username) }}" class="hover:underline">{{ $t->display_name }}</a>
                                </h2>
                                <p class="truncate text-xs font-medium text-ink-600">
                                    {{ $t->region?->name ?? 'Jabodetabek' }} · {{ $t->experience_years ?? 0 }} thn pengalaman
                                </p>
                            </div>
                        </div>

                        <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-ink-600">
                            {{ $t->tagline ?: ($t->bio ?: 'Siap berkolaborasi membantu UMKM mengembangkan aset visual dan konten digital.') }}
                        </p>

                        @if($thumbs->isNotEmpty())
                            <ul class="mt-4 grid grid-cols-3 gap-2" aria-label="Cuplikan portofolio {{ $t->display_name }}">
                                @foreach($thumbs as $item)
                                    <li class="overflow-hidden rounded-lg border border-line bg-mint-50">
                                        <img src="{{ $item->media->first()?->thumb_url ?? asset_image('fallback') }}" alt="{{ $item->title }}" width="160" height="120" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover">
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-3.5 text-xs">
                        <span class="font-semibold text-ink-600">{{ $t->portfolio_items_count }} karya portofolio</span>
                        <a href="{{ route('talent.public', $t->username) }}" class="inline-flex min-h-[36px] items-center font-bold text-forest-700 underline decoration-forest-700/40 underline-offset-4 hover:decoration-forest-700">
                            Lihat portofolio
                        </a>
                    </div>
                </article>
            @empty
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-empty-state icon="users" title="Kreator tidak ditemukan" text="Coba kata kunci lain atau perluas wilayah ke seluruh Jabodetabek.">
                        <x-button :href="route('public.creators')" variant="outline" size="sm">Lihat semua kreator</x-button>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $talents->links() }}</div>
    </section>
</x-layouts.public>
