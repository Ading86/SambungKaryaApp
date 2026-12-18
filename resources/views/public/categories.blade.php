<x-layouts.public title="Kategori Keahlian & Bidang Usaha">
    <section class="border-b border-line bg-cream-100/60">
        <div class="content-shell py-10">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="page-title font-extrabold text-forest-900">Kategori keahlian &amp; sektor usaha</h1>
                    <p class="page-lead mt-2.5">
                        SambungKarya memfokuskan proyek pada tiga bidang digital yang paling dibutuhkan UMKM Bogor agar proses seleksi kreator tetap cepat dan tepat sasaran.
                    </p>
                </div>
                <div class="rounded-xl border border-line bg-white px-4 py-2.5">
                    <p class="text-xs font-semibold text-ink-600">Rentang anggaran proyek</p>
                    <p class="text-base font-extrabold text-forest-900">{{ rupiah($minBudget) }} - {{ rupiah($maxBudget) }} <span class="text-xs font-medium text-ink-600">/ talenta</span></p>
                </div>
            </div>
        </div>
    </section>

    {{-- 1. Tiga Bidang Keahlian Kreator --}}
    <section class="section-shell content-shell" aria-labelledby="kat-utama">
        <div class="mb-7">
            <h2 id="kat-utama" class="section-title font-extrabold text-forest-900">Tiga bidang keahlian utama</h2>
            <p class="mt-1.5 text-sm text-ink-600 sm:text-base">Pilih kategori untuk meninjau proyek yang sedang dibuka atau melihat portofolio kreator di dalamnya.</p>
        </div>

        @php
            $examples = [
                'desain-grafis' => ['Logo usaha & identitas warna', 'Desain label stiker & kemasan produk', 'Poster promo, menu kedai, dan banner toko'],
                'content-creator' => ['Foto produk katalog untuk e-commerce', 'Naskah & produksi konten Instagram/TikTok', 'Konten edukasi atau ulasan produk lokal'],
                'video-editor' => ['Video promosi produk durasi 30-60 detik', 'Pemotongan Reels / TikTok lengkap dengan teks', 'Kompilasi cuplikan acara atau profil usaha'],
            ];
        @endphp

        <div class="grid gap-6 lg:grid-cols-3">
            @forelse($categories as $c)
                <article class="card flex flex-col overflow-hidden">
                    <div class="aspect-[16/10] w-full overflow-hidden border-b border-line bg-mint-50">
                        <img src="{{ asset_image('kategori-'.$c->slug) }}" alt="Ilustrasi {{ $c->name }}" width="480" height="300" loading="lazy" decoding="async" class="size-full object-cover">
                    </div>

                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex size-10 items-center justify-center rounded-lg bg-mint-50 text-forest-700">
                                    <x-icon :name="$c->icon" class="size-5"/>
                                </span>
                                <span class="rounded-md bg-cream-100 px-2.5 py-1 text-xs font-bold text-accent-700">
                                    {{ $c->projects_count }} proyek terbuka
                                </span>
                            </div>

                            <h3 class="mt-4 text-xl font-extrabold text-forest-900">{{ $c->name }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink-600">{{ $c->description }}</p>

                            @if(isset($examples[$c->slug]))
                                <div class="mt-4 border-t border-line pt-4">
                                    <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Contoh kebutuhan umum</p>
                                    <ul class="mt-2 space-y-1.5 text-sm text-forest-900">
                                        @foreach($examples[$c->slug] as $ex)
                                            <li class="flex items-start gap-2">
                                                <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-forest-700"/>
                                                <span>{{ $ex }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 space-y-3 border-t border-line pt-4">
                            <p class="text-xs font-semibold text-ink-600">{{ number_format($c->talent_profiles_count, 0, ',', '.') }} kreator terdaftar di kategori ini</p>
                            <div class="grid grid-cols-2 gap-2">
                                <x-button :href="route('public.projects', ['kategori' => $c->slug])" size="sm" variant="outline">Lihat proyek</x-button>
                                <x-button :href="route('public.creators', ['kategori' => $c->slug])" size="sm">Cari kreator</x-button>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="lg:col-span-3">
                    <x-empty-state icon="palette" title="Kategori belum tersedia" text="Jalankan seeder untuk menampilkan kategori keahlian."/>
                </div>
            @endforelse
        </div>
    </section>

    {{-- 2. Bidang Usaha UMKM Bogor & Cakupan Wilayah --}}
    <section class="border-y border-line bg-white py-14">
        <div class="mx-auto grid max-w-page items-start gap-10 px-4 sm:px-6 lg:grid-cols-[0.95fr_1.05fr]">
            <div>
                <h2 class="text-2xl font-extrabold leading-tight text-forest-900 sm:text-3xl">Bidang usaha UMKM yang tergabung di Bogor</h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-600 sm:text-base">
                    Pemilik usaha di Kota maupun Kabupaten Bogor dari berbagai sektor dapat membuat brief proyek tanpa harus memiliki tim pemasaran internal.
                </p>

                <div class="mt-6 flex flex-col items-start gap-5 sm:flex-row sm:items-center">
                    <img src="{{ asset_image('kolase-produk') }}" alt="Produk UMKM Bogor: kemasan camilan, tas anyaman, produk alami, dan tanaman hias" width="260" height="260" loading="lazy" decoding="async" class="w-48 shrink-0 rounded-2xl border border-line bg-cream-50 p-2.5">

                    <div class="space-y-4">
                        <div class="rounded-xl border border-line bg-cream-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-forest-700">Wilayah UMKM</p>
                            <p class="mt-1 text-sm font-bold text-forest-900">{{ $umkmAreas->pluck('name')->join(', ') ?: 'Kota Bogor & Kabupaten Bogor' }}</p>
                        </div>
                        @if($creatorAreas->isNotEmpty())
                            <div class="rounded-xl border border-line bg-mint-50 p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-forest-700">Asal Kreator Digital</p>
                                <p class="mt-1 text-sm font-semibold text-forest-900">Terbuka dari seluruh Jabodetabek ({{ $creatorAreas->pluck('name')->join(', ') }} serta Bogor).</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line bg-cream-50 px-5 py-3.5">
                    <p class="text-sm font-extrabold text-forest-900">Direktori bidang usaha UMKM</p>
                    <span class="text-xs font-bold text-ink-600">{{ $businessTypes->count() }} sektor</span>
                </div>
                <ul class="grid divide-y divide-line sm:grid-cols-2 sm:divide-x">
                    @foreach($businessTypes as $b)
                        <li class="flex items-center gap-3 px-5 py-3.5">
                            <img src="{{ asset_image('business-'.$b->slug) }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="size-10 shrink-0 rounded-lg object-cover">
                            <span class="text-sm font-bold text-forest-900">{{ $b->name }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-mint-50 px-5 py-4">
                    <span class="text-sm font-semibold text-forest-900">Usaha Anda berada di Kota atau Kab. Bogor?</span>
                    <x-button :href="route('register', ['peran' => 'umkm'])" size="sm" icon="store">Daftarkan Usaha</x-button>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
