@php
    $p = $kind === 'umkm' ? $u->umkmProfile : $u->talentProfile;
    $waUrl = whatsapp_url($p?->phone, 'Halo '.$u->displayName().', kami dari tim SambungKarya ingin menghubungi Anda.');
    $mapsUrl = $kind === 'umkm' ? $p?->googleMapsUrl() : null;
@endphp
<x-layouts.admin :title="$u->displayName()">
    <a href="{{ route($prefix.'.index') }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>{{ $title }}</a>
    <div class="mt-3 flex flex-wrap items-center gap-4">
        <x-avatar :user="$u" size="size-16" class="text-xl"/>
        <div class="min-w-0 flex-1">
            <h1 class="text-3xl">{{ $u->displayName() }}</h1>
            <p class="text-ink-600">{{ $u->email }} · bergabung {{ $u->created_at->translatedFormat('j M Y') }}</p>
        </div>
        <x-status-pill :tone="status_tone($u->status->value)" :label="$u->status->label()"/>
        <div class="flex flex-wrap gap-2">
            @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm border border-forest-700/30 bg-mint-50 text-forest-700 hover:bg-mint-100">
                    <x-icon name="message-circle" class="size-4"/>Hubungi WhatsApp
                </a>
            @endif
            @if($kind === 'creator')
                @php
                    $creatorProjects = $p?->collaborations?->pluck('project.title')->filter()->unique()->values()->all() ?? [];
                @endphp
                <x-warning-modal :user="$u" :projects="$creatorProjects" button-class="btn btn-sm border border-accent-500/60 bg-cream-100 text-forest-900 hover:bg-accent-500/25" icon-class="size-4 text-accent-700"/>
            @endif
            @if($u->status->value === 'pending')
                <x-reject-modal :user="$u" button-class="btn btn-outline btn-sm"/>
                <form method="POST" action="{{ route('admin.users.approve', $u) }}">@csrf<button class="btn btn-primary btn-sm">Setujui</button></form>
            @endif
            <x-button :href="route($prefix.'.edit', $u)" variant="outline" size="sm" icon="pencil">Ubah</x-button>
            <x-confirm-form :action="route('admin.users.destroy', $u)" method="DELETE" label="Hapus" variant="danger" icon="trash-2" title="Hapus akun ini?" text="Akun dihapus (soft delete) dan tidak bisa masuk lagi." confirm="Ya, hapus"/>
        </div>
    </div>

    @if($u->isRejected() && $u->rejection_reason)
        <div class="mt-5 rounded-xl border border-danger/25 bg-danger-soft p-4 text-sm">
            <p class="font-extrabold text-danger">Alasan penolakan terakhir:</p>
            <p class="mt-1 text-forest-900">{{ $u->rejection_reason }}</p>
        </div>
    @endif

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="text-lg">Profil</h2>
            <dl class="mt-3 space-y-2 text-sm">
                @if($kind === 'umkm')
                    @foreach([['Pemilik', $u->name], ['Usaha', $p?->business_name], ['Deskripsi', $p?->description], ['Jenis', $p?->businessType?->name], ['Wilayah', $p?->region?->name], ['Telepon / WA', $p?->phone], ['Alamat', $p?->address]] as [$l, $v])
                        <div class="flex justify-between gap-4"><dt class="shrink-0 text-ink-600">{{ $l }}</dt><dd class="text-right font-bold">{{ $v ?: '-' }}</dd></div>
                    @endforeach
                    <div class="flex justify-between gap-4 border-t border-line pt-2">
                        <dt class="text-ink-600">Koordinat Peta</dt>
                        <dd class="text-right font-bold">
                            @if($mapsUrl)
                                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-forest-700 underline">
                                    {{ $p->latitude }}, {{ $p->longitude }} <x-icon name="external-link" class="size-3.5"/>
                                </a>
                            @else
                                <span class="text-accent-700">Belum diisi</span>
                            @endif
                        </dd>
                    </div>
                @else
                    @php
                        $availLabel = match ($p?->availability) {
                            'open' => 'Tersedia menerima proyek',
                            'busy' => 'Sedang sibuk',
                            default => '-',
                        };
                    @endphp
                    @foreach([
                        ['Nama Tampilan', $p?->display_name ?: $u->name],
                        ['Username', $p?->username ? '@'.$p->username : '-'],
                        ['Tagline', $p?->tagline],
                        ['Kategori Utama', $p?->category?->name],
                        ['Wilayah Asal', $p?->region?->name],
                        ['Nomor WhatsApp', $p?->phone],
                        ['Pengalaman', ($p?->experience_years ?? 0).' tahun'],
                        ['Ketersediaan', $availLabel],
                    ] as [$l, $v])
                        <div class="flex justify-between gap-4"><dt class="shrink-0 text-ink-600">{{ $l }}</dt><dd class="text-right font-bold">{{ $v ?: '-' }}</dd></div>
                    @endforeach
                    @if($p?->username)
                        <div class="flex justify-between gap-4 border-t border-line pt-2">
                            <dt class="text-ink-600">Profil Publik</dt>
                            <dd class="text-right font-bold">
                                <a href="{{ route('talent.public', $p->username) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-forest-700 underline">
                                    Lihat profil publik <x-icon name="external-link" class="size-3.5"/>
                                </a>
                            </dd>
                        </div>
                    @endif
                @endif
            </dl>
        </section>

        @if($kind === 'umkm')
            <section class="card flex flex-col p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg">Bukti Foto Toko / Usaha</h2>
                    @if($p?->store_photo_path)
                        <a href="{{ Storage::disk('public')->url($p->store_photo_path) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-forest-700 underline">Buka ukuran penuh</a>
                    @endif
                </div>
                @if($p?->store_photo_path)
                    <div class="mt-3 flex-1 overflow-hidden rounded-xl border border-line bg-cream-50">
                        <img src="{{ Storage::disk('public')->url($p->store_photo_path) }}" alt="Foto toko {{ $p->business_name }}" decoding="async" class="h-64 w-full object-cover lg:h-full lg:min-h-[260px]">
                    </div>
                @else
                    <p class="mt-3 rounded-xl border border-line bg-cream-50 p-4 text-sm font-semibold text-accent-700">UMKM belum mengunggah foto toko.</p>
                @endif
            </section>

            <section class="card p-5 lg:col-span-2">
                @if($mapsUrl)
                    <div x-data="interactiveMap({ initialLat: @js((string) $p->latitude), initialLng: @js((string) $p->longitude), readonly: true })" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-lg">Peta Lokasi Usaha</h2>
                                <p class="text-xs text-ink-600">Cocokkan titik pin pada peta jalan maupun satelit dengan alamat dan foto toko di atas.</p>
                            </div>
                            <div class="inline-flex rounded-lg border border-line bg-cream-50 p-1 text-xs font-bold" role="group" aria-label="Mode peta admin">
                                <button type="button" @click="setMode('street')" :class="mode === 'street' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'" class="min-h-[34px] rounded-md px-3 transition">Peta Jalan</button>
                                <button type="button" @click="setMode('satellite')" :class="mode === 'satellite' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'" class="min-h-[34px] rounded-md px-3 transition">Satelit</button>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-line bg-mint-50">
                            <div x-ref="mapBox" class="h-80 w-full sm:h-96" aria-label="Peta lokasi usaha"></div>
                        </div>
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-bold text-forest-700 underline">
                            <x-icon name="external-link" class="size-3.5"/>Buka koordinat di Google Maps
                        </a>
                    </div>
                @else
                    <h2 class="text-lg">Peta Lokasi Usaha</h2>
                    <p class="mt-3 rounded-xl border border-line bg-cream-50 p-4 text-sm font-semibold text-accent-700">UMKM belum menentukan titik koordinat lokasi.</p>
                @endif
            </section>

            <section class="card p-5 lg:col-span-2">
                <h2 class="text-lg">Proyek ({{ $p?->projects->count() ?? 0 }})</h2>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @forelse($p?->projects ?? [] as $pr)
                        <li class="flex items-center justify-between gap-3 py-2"><a class="font-semibold hover:underline" href="{{ route('admin.projects.show', $pr) }}">{{ $pr->title }}</a><x-status-pill :tone="status_tone($pr->status->value)" :label="$pr->status->label()"/></li>
                    @empty
                        <li class="py-2 text-ink-600">Belum ada proyek.</li>
                    @endforelse
                </ul>
            </section>
        @else
            <section class="card flex flex-col justify-between gap-4 p-5">
                <div class="space-y-4">
                    <div>
                        <h2 class="text-lg">Tentang &amp; Keahlian</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-forest-900">{{ $p?->bio ?: 'Kreator belum mengisi bio.' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Keahlian &amp; Alat</p>
                        @if(! empty($p?->skills))
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($p->skills as $sk)
                                    <span class="rounded-full bg-mint-50 px-3 py-1 text-xs font-bold text-forest-700">{{ $sk }}</span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1 text-sm text-ink-600">Belum diisi.</p>
                        @endif
                    </div>

                    @php
                        $socialMap = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'behance' => 'Behance', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'website' => 'Situs Web'];
                        $filledLinks = collect($p?->social_links ?? [])->filter()->all();
                    @endphp
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Tautan Sosial</p>
                        @if($filledLinks)
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($filledLinks as $lk => $lv)
                                    <a href="{{ $lv }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg border border-line bg-cream-50 px-2.5 py-1 text-xs font-bold text-forest-700 hover:bg-mint-50">
                                        {{ $socialMap[$lk] ?? ucfirst($lk) }} <x-icon name="external-link" class="size-3"/>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1 text-sm text-ink-600">Belum ada tautan sosial.</p>
                        @endif
                    </div>

                    @if($p?->defaultBankAccount)
                        <div class="border-t border-line pt-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Rekening / E-Wallet Utama</p>
                            <p class="mt-1 text-sm font-bold text-forest-900">
                                {{ $p->defaultBankAccount->provider }} - {{ $p->defaultBankAccount->account_number }} ({{ $p->defaultBankAccount->account_name }})
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card p-5 lg:col-span-2">
                <h2 class="text-lg">Portofolio ({{ $p?->portfolioItems->count() ?? 0 }})</h2>
                <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @forelse($p?->portfolioItems ?? [] as $it)
                        <li><img src="{{ $it->media->first()?->thumb_url ?? asset_image('fallback') }}" alt="{{ $it->title }}" loading="lazy" decoding="async" class="aspect-[4/3] w-full rounded-xl bg-mint-100 object-cover"><p class="mt-1 truncate text-xs font-semibold">{{ $it->title }}</p></li>
                    @empty
                        <li class="col-span-full text-sm text-ink-600">Belum ada karya.</li>
                    @endforelse
                </ul>
            </section>

            @php $sentWarnings = $logs->where('action', 'admin.creator.warned'); @endphp
            @if($sentWarnings->isNotEmpty())
                <section class="card p-5 lg:col-span-2">
                    <h2 class="text-lg">Riwayat Peringatan Email ({{ $sentWarnings->count() }})</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach($sentWarnings as $w)
                            <li class="flex flex-wrap items-start justify-between gap-2 py-2.5">
                                <div class="min-w-0">
                                    <p class="font-bold text-forest-900">{{ $w->meta['reason'] ?? 'Peringatan dikirim' }}</p>
                                    @if(! empty($w->meta['project_title']))
                                        <p class="text-xs font-semibold text-forest-700">Proyek: {{ $w->meta['project_title'] }}</p>
                                    @endif
                                    @if(! empty($w->meta['message']))
                                        <p class="mt-1 line-clamp-2 text-xs text-ink-600">{{ $w->meta['message'] }}</p>
                                    @endif
                                </div>
                                <time class="shrink-0 text-xs font-medium text-ink-600">{{ $w->created_at->translatedFormat('j M Y, H:i') }}</time>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>
</x-layouts.admin>
