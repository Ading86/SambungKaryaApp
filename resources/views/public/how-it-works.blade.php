<x-layouts.public title="Cara Kerja SambungKarya">
    <section class="border-b border-line bg-cream-100/60">
        <div class="mx-auto max-w-page px-4 py-10 sm:px-6">
            <div class="max-w-2xl">
                <h1 class="page-title font-bold text-forest-900">Cara kerja yang jelas untuk UMKM dan kreator</h1>
                <p class="mt-2.5 text-base leading-relaxed text-ink-600">
                    Tidak ada lelang harga atau negosiasi berkepanjangan. UMKM menentukan anggaran sejak awal, dana ditahan aman oleh platform, dan hasil dikerjakan hingga tuntas sesuai kesepakatan brief.
                </p>
            </div>
        </div>
    </section>

    {{-- Alur interaktif per peran --}}
    <section class="mx-auto max-w-page px-4 py-12 sm:px-6" x-data="{ role: 'umkm' }">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="section-title font-bold text-forest-900">Pilih sudut pandang alur kerja</h2>
            <div role="tablist" aria-label="Pilih peran alur kerja" class="inline-flex rounded-xl border border-line bg-white p-1">
                <button type="button" role="tab" :aria-selected="role === 'umkm'" @click="role = 'umkm'"
                        :class="role === 'umkm' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'"
                        class="min-h-[44px] rounded-lg px-4 text-sm font-bold transition-colors">Untuk UMKM Bogor</button>
                <button type="button" role="tab" :aria-selected="role === 'talent'" @click="role = 'talent'"
                        :class="role === 'talent' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'"
                        class="min-h-[44px] rounded-lg px-4 text-sm font-bold transition-colors">Untuk Kreator</button>
            </div>
        </div>

        <ol x-show="role === 'umkm'" class="card mt-6 grid divide-y divide-line overflow-hidden sm:grid-cols-2 sm:divide-x lg:grid-cols-4 lg:divide-y-0">
            @foreach([
                ['Tulis brief proyek', 'Pilih kategori keahlian, jelaskan produk usaha Anda, hasil akhir yang dibutuhkan, tenggat waktu, serta anggaran per talenta ('.rupiah($minBudget).' - '.rupiah($maxBudget).').'],
                ['Bandingkan pelamar', 'Tinjau pesan lamaran dan portofolio asli dari hingga 3 pelamar secara berdampingan, lalu pilih kreator yang paling cocok.'],
                ['Bayar aman via Midtrans', 'Selesaikan pembayaran dalam '.$paymentDueHours.' jam tepat sesuai anggaran tanpa biaya tambahan. Dana ditahan aman oleh SambungKarya.'],
                ['Tinjau hasil & revisi', 'Periksa file atau tautan hasil kerja. Jika perlu penyesuaian, Anda berhak meminta hingga '.$maxRevisions.' kali revisi sebelum dana dicairkan.'],
            ] as $n => [$t, $d])
                <li class="p-6">
                    <span class="font-sans text-xs font-extrabold tracking-wide text-accent-700">UMKM · 0{{ $n + 1 }}</span>
                    <h3 class="mt-2 text-lg font-extrabold text-forest-900">{{ $t }}</h3>
                    <p class="mt-2 text-base leading-relaxed text-ink-600">{{ $d }}</p>
                </li>
            @endforeach
        </ol>

        <ol x-show="role === 'talent'" x-cloak class="card mt-6 grid divide-y divide-line overflow-hidden sm:grid-cols-2 sm:divide-x lg:grid-cols-4 lg:divide-y-0">
            @foreach([
                ['Lengkapi profil & portofolio', 'Unggah minimal 1 karya terbaik Anda dan pilih kategori keahlian utama agar UMKM dapat menilai gaya kerja Anda.'],
                ['Lamar proyek yang sesuai', 'Filter proyek berdasarkan anggaran, tenggat, dan sistem kerja (jarak jauh atau di lokasi Bogor), lalu kirim lamaran beserta portofolio relevan.'],
                ['Kerjakan setelah dana masuk', 'Anda baru mulai mengerjakan proyek setelah status pembayaran UMKM terkonfirmasi masuk di sistem penahanan dana.'],
                ['Kirim hasil & terima bayaran', 'Unggah tautan atau berkas final. Setelah disetujui UMKM (atau otomatis dalam '.$autoConfirmDays.' hari), bayaran net masuk ke antrean pencairan rekening Anda.'],
            ] as $n => [$t, $d])
                <li class="p-6">
                    <span class="font-sans text-xs font-extrabold tracking-wide text-accent-700">KREATOR · 0{{ $n + 1 }}</span>
                    <h3 class="mt-2 text-lg font-extrabold text-forest-900">{{ $t }}</h3>
                    <p class="mt-2 text-base leading-relaxed text-ink-600">{{ $d }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Transparansi biaya & jaminan --}}
    <section class="border-y border-line bg-white py-12">
        <div class="mx-auto max-w-page px-4 sm:px-6">
            <h2 class="section-title font-bold text-forest-900">Transparansi biaya &amp; perlindungan dana</h2>
            <p class="mt-1.5 max-w-2xl text-base leading-relaxed text-ink-600">Semua aturan perhitungan biaya dan revisi tercatat di sistem sejak kolaborasi dimulai.</p>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div class="card bg-cream-50 p-6">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-10 items-center justify-center rounded-lg bg-white text-forest-700 border border-line"><x-icon name="store" class="size-5"/></span>
                        <div>
                            <h3 class="text-lg font-extrabold text-forest-900">Aturan untuk UMKM</h3>
                            <p class="text-xs font-semibold text-ink-600">Kota &amp; Kabupaten Bogor</p>
                        </div>
                    </div>
                    <ul class="mt-4 space-y-2.5 border-t border-line pt-4 text-base leading-relaxed text-forest-900">
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span><strong>0% biaya tambahan</strong> di atas anggaran yang Anda tentukan sendiri.</span></li>
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span>Dana pembayaran aman tertahan sampai Anda menerima hasil atau lewat {{ $autoConfirmDays }} hari tanpa kendala.</span></li>
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span>Maksimal <strong>{{ $maxRevisions }} kali revisi</strong> per kolaborasi untuk menjaga ruang lingkup tetap adil.</span></li>
                    </ul>
                </div>

                <div class="card bg-mint-50/70 p-6">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-10 items-center justify-center rounded-lg bg-white text-forest-700 border border-line"><x-icon name="user-round" class="size-5"/></span>
                        <div>
                            <h3 class="text-lg font-extrabold text-forest-900">Aturan untuk Kreator</h3>
                            <p class="text-xs font-semibold text-ink-600">Seluruh Jabodetabek</p>
                        </div>
                    </div>
                    <ul class="mt-4 space-y-2.5 border-t border-line pt-4 text-base leading-relaxed text-forest-900">
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span><strong>Potongan platform {{ $feePercent }}%</strong> dihitung transparan dari nilai proyek dan hanya berlaku saat kolaborasi selesai.</span></li>
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span>Konfirmasi otomatis dalam <strong>{{ $autoConfirmDays }} hari</strong> jika UMKM belum merespons setelah hasil dikirim.</span></li>
                        <li class="flex items-start gap-2.5"><x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-forest-700"/><span>Dana hasil kerja ditransfer ke rekening bank/e-wallet yang Anda simpan di menu Penghasilan.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ Ringkas --}}
    <section class="mx-auto max-w-page px-4 py-12 sm:px-6">
        <div class="grid gap-8 lg:grid-cols-[0.9fr_1.4fr]">
            <div>
                <h2 class="section-title font-bold text-forest-900">Pertanyaan yang sering ditanyakan</h2>
                <p class="mt-2 text-base leading-relaxed text-ink-600">Informasi penting sebelum Anda membuat akun UMKM maupun kreator di SambungKarya.</p>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    <x-button :href="route('register', ['peran' => 'umkm'])" size="sm" icon="store">Daftar UMKM</x-button>
                    <x-button :href="route('register', ['peran' => 'talent'])" size="sm" variant="outline" icon="user-round">Daftar Kreator</x-button>
                </div>
            </div>

            <div class="card divide-y divide-line overflow-hidden">
                @foreach([
                    ['Apakah kreator di luar Bogor boleh mendaftar?', 'Boleh. Kreator dari seluruh Jabodetabek (Jakarta, Bogor, Depok, Tangerang, Bekasi) dapat mendaftar dan melamar proyek UMKM Bogor, terutama untuk pekerjaan jarak jauh atau campuran.'],
                    ['Kenapa anggaran proyek sudah ditetapkan UMKM?', 'Supaya UMKM dengan skala usaha mikro hingga menengah tetap memiliki kepastian biaya, dan kreator dapat langsung memilih proyek yang nilai imbalannya sesuai tanpa perang harga.'],
                    ['Bagaimana jika terjadi kendala di tengah kolaborasi?', 'Baik UMKM maupun kreator dapat mengajukan laporan masalah langsung dari halaman kolaborasi agar ditinjau Super Admin, termasuk keputusan lanjutan atau pengembalian dana sesuai bukti kerja.'],
                    ['Apakah akun baru langsung bisa bertransaksi?', 'Setiap pendaftaran memverifikasi email dengan kode OTP. Admin juga memantau verifikasi akun guna menjaga keaslian profil UMKM dan portofolio kreator.'],
                ] as [$q, $a])
                    <details class="group">
                        <summary class="flex min-h-[56px] cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-left text-base font-bold text-forest-900 hover:bg-cream-50">
                            <span>{{ $q }}</span>
                            <x-icon name="chevron-down" class="size-4 shrink-0 text-ink-600 transition group-open:rotate-180"/>
                        </summary>
                        <div class="border-t border-line bg-cream-50/70 px-5 py-4 text-base leading-relaxed text-ink-600">{{ $a }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
