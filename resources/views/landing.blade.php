<x-layouts.public title="Hubungkan UMKM Bogor dengan Kreator Digital">
    {{-- 1. Hero: pembuka ringkas dengan akses langsung pasang proyek & jelajah proyek terbuka --}}
    <section class="border-b border-line bg-cream-50">
        <div class="content-shell grid items-center gap-10 py-10 sm:py-12 lg:grid-cols-[1.12fr_0.88fr] lg:py-16">
            <div>
                <p class="eyebrow mb-4">Marketplace kreator untuk UMKM Bogor</p>
                <h1 class="display-title font-bold tracking-tight text-forest-900">
                    Temukan <span class="text-forest-700">kreator digital</span> yang pas untuk usaha Bogor Anda.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-600 sm:text-lg">
                    SambungKarya mempertemukan UMKM Kota dan Kabupaten Bogor dengan desainer grafis, content creator, dan editor video di Jabodetabek. Anggaran ditetapkan sejak awal dan dana ditahan aman hingga hasil disetujui.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <x-button :href="route('register', ['peran' => 'umkm'])" icon="store" class="w-full sm:w-auto">Pasang proyek UMKM</x-button>
                    <x-button :href="route('public.projects')" variant="outline" icon="search" class="w-full sm:w-auto">Jelajahi proyek</x-button>
                </div>

                <dl class="mt-10 grid max-w-xl grid-cols-3 divide-x divide-line border-t border-line pt-5">
                    <div class="pr-3">
                        <dt class="text-xs font-bold text-ink-600">UMKM Bogor</dt>
                        <dd class="mt-1 text-2xl font-bold text-forest-900 tabular-nums" data-count="{{ $stats['umkm'] }}">{{ number_format($stats['umkm'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="px-4">
                        <dt class="text-xs font-bold text-ink-600">Kreator Aktif</dt>
                        <dd class="mt-1 text-2xl font-bold text-forest-900 tabular-nums" data-count="{{ $stats['talent'] }}">{{ number_format($stats['talent'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="pl-4">
                        <dt class="text-xs font-bold text-ink-600">Proyek Tuntas</dt>
                        <dd class="mt-1 text-2xl font-bold text-forest-900 tabular-nums" data-count="{{ $stats['done'] }}">{{ number_format($stats['done'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            <figure class="rounded-card border border-line bg-white p-2">
                <div class="overflow-hidden rounded-control bg-mint-100">
                    <img src="{{ asset_image('hero') }}" alt="Pemilik usaha Bogor berdiskusi dengan kreator digital" width="800" height="600" decoding="async" fetchpriority="high" class="aspect-[4/3] w-full object-cover">
                </div>
                <figcaption class="flex flex-wrap items-center justify-between gap-2 px-2 pt-3 pb-1 text-xs font-semibold text-forest-900">
                    <span>UMKM Kota &amp; Kab. Bogor × Kreator Jabodetabek</span>
                    <span class="font-bold text-accent-700">{{ rupiah($minBudget) }} - {{ rupiah($maxBudget) }} / talenta</span>
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- 2. Bidang Keahlian: pintu masuk cepat ke halaman Proyek & Kategori --}}
    <section class="section-shell">
        <div class="content-shell grid gap-8 lg:grid-cols-[0.85fr_2.15fr] lg:items-start">
            <div class="lg:sticky lg:top-24">
                <h2 class="section-title font-bold text-forest-900">Tiga bidang keahlian yang paling dibutuhkan UMKM</h2>
                <p class="page-lead mt-3">Mulai dari desain logo &amp; kemasan, produksi konten foto, hingga editing video pendek siap unggah.</p>
                <a href="{{ route('public.categories') }}" class="link-arrow mt-4">Lihat kategori &amp; sektor usaha</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                @forelse($categories as $c)
                    <x-category-tile :category="$c" :href="route('public.projects', ['kategori' => $c->slug])" :subtitle="$c->projects_count.' proyek · '.$c->talent_profiles_count.' kreator'" cta="Lihat proyek kategori ini"/>
                @empty
                    <x-empty-state class="sm:col-span-3" icon="palette" title="Kategori belum tersedia" text="Jalankan seeder untuk mengisi kategori."/>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3. Cuplikan Proyek Terbuka (tautan langsung ke detail proyek publik & halaman semua proyek) --}}
    <section class="border-y border-line bg-white py-14">
        <div class="mx-auto max-w-page px-4 sm:px-6">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="section-title font-bold text-forest-900">Proyek terbuka terbaru</h2>
                    <p class="mt-1 text-sm text-ink-600 sm:text-base">Klik proyek mana saja untuk membaca brief, ekspektasi hasil, dan anggaran per talenta secara lengkap.</p>
                </div>
                <x-link-arrow :href="route('public.projects')">Semua proyek terbuka</x-link-arrow>
            </div>
            <div class="space-y-3">
                @forelse($projects as $p)
                    <x-project-card :project="$p" :href="route('public.projects.show', $p)"/>
                @empty
                    <x-empty-state icon="briefcase" title="Belum ada proyek dibuka" text="Proyek dari UMKM akan muncul di sini."/>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 4. Pilar Jaminan & Tautan ke Halaman Cara Kerja --}}
    <section class="border-b border-forest-700/15 bg-mint-50 py-14">
        <div class="mx-auto max-w-page px-4 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="section-title font-bold text-forest-900">Kolaborasi terstruktur tanpa perang harga</h2>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-600 sm:text-base">Setiap proyek mengikuti alur transparan dari brief, penahanan dana, hingga pencairan yang adil bagi kedua pihak.</p>
                </div>
                <x-button :href="route('public.how')" variant="outline" class="!bg-white">Pelajari cara kerja lengkap</x-button>
            </div>

            <div class="mt-8 grid divide-y divide-forest-700/15 rounded-2xl border border-forest-700/15 bg-white md:grid-cols-3 md:divide-x md:divide-y-0">
                <div class="p-6" data-reveal>
                    <img src="{{ asset_image('feature-budget') }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-12 rounded-lg object-cover">
                    <h3 class="mt-3 text-base font-extrabold text-forest-900">Anggaran jelas sejak awal</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-600">UMKM membayar 100% sesuai nominal proyek tanpa biaya tambahan tersembunyi. Potongan operasional {{ $feePercent }}% berlaku transparan dari sisi kreator.</p>
                </div>
                <div class="p-6" data-reveal>
                    <img src="{{ asset_image('feature-payment') }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-12 rounded-lg object-cover">
                    <h3 class="mt-3 text-base font-extrabold text-forest-900">Dana ditahan aman via Midtrans</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-600">Pembayaran disimpan di rekening penampungan platform dan baru masuk ke antrean pencairan kreator setelah hasil kerja dikonfirmasi.</p>
                </div>
                <div class="p-6" data-reveal>
                    <img src="{{ asset_image('feature-revisions') }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-12 rounded-lg object-cover">
                    <h3 class="mt-3 text-base font-extrabold text-forest-900">Hak revisi hingga {{ $maxRevisions }} kali</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-600">Batas revisi dan tenggat konfirmasi tercatat jelas agar UMKM mendapatkan karya sesuai brief sekaligus melindungi waktu kreator.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Kreator Terkurasi (preview menuju Direktori Kreator) --}}
    @if($talents->isNotEmpty())
    <section class="mx-auto max-w-page px-4 py-14 sm:px-6">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="section-title font-bold text-forest-900">Kreator yang siap diajak bekerja sama</h2>
                <p class="mt-1 text-sm text-ink-600">Telusuri profil publik dan riwayat karya kreator dari Jabodetabek.</p>
            </div>
            <x-link-arrow :href="route('public.creators')">Buka direktori kreator</x-link-arrow>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($talents as $t)
                <x-talent-card :talent="$t" :href="route('talent.public', $t->username)"/>
            @endforeach
        </div>
    </section>
    @endif

    {{-- 6. Penutup CTA --}}
    <section class="mx-auto max-w-page px-4 pb-4 sm:px-6">
        <div class="relative overflow-hidden rounded-2xl border border-forest-900 bg-forest-700 text-white" data-reveal>
            <img src="{{ asset_image('bogor-cta') }}" alt="" aria-hidden="true" width="900" height="320" loading="lazy" decoding="async" class="mask-fade-left pointer-events-none absolute inset-y-0 right-0 hidden h-full w-[55%] object-cover object-center opacity-85 md:block">
            <div class="relative z-10 flex flex-col gap-6 px-6 py-10 sm:px-12 sm:py-12 md:flex-row md:items-center md:justify-between">
                <div class="max-w-lg rounded-xl bg-forest-700/85 md:p-2">
                    <h2 class="text-2xl font-extrabold leading-tight !text-white sm:text-3xl">Siap memulai proyek pertama bersama talenta lokal?</h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-mint-100">Buat akun UMKM untuk memasang kebutuhan proyek, atau buat profil kreator dan unggah portofolio Anda.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-button :href="route('register', ['peran' => 'umkm'])" variant="primary" class="!bg-forest-600 border border-mint-100/40 hover:!bg-forest-500">Daftar sebagai UMKM</x-button>
                    <x-button :href="route('register', ['peran' => 'talent'])" variant="accent">Daftar sebagai Kreator</x-button>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
