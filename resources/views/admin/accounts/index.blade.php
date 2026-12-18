<x-layouts.admin :title="$title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $title }}</h1>
            <p class="mt-1 text-sm text-ink-600 sm:text-base">Kelola, verifikasi, dan pantau aktivitas akun.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-export-dropdown route="admin.export" :params="['type' => 'pengguna', 'kind' => $kind]"/>
            <x-button :href="route($prefix.'.create')" size="sm" icon="plus">Tambah {{ $single }}</x-button>
        </div>
    </div>

    <form method="GET" class="card mt-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-12" role="search">
        <div class="relative lg:col-span-4">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-400"/>
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email…" class="field !py-2.5 !pl-10 !text-sm" aria-label="Cari">
        </div>
        <select name="status" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Status">
            <option value="">Semua status</option>
            @foreach(\App\Enums\UserStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <select name="wilayah" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Wilayah">
            <option value="">{{ $kind === 'umkm' ? 'Kota & Kab. Bogor' : 'Semua wilayah' }}</option>
            @foreach($regions as $r)
                <option value="{{ $r->id }}" @selected((string) request('wilayah') === (string) $r->id)>{{ $r->name }}</option>
            @endforeach
        </select>
        @if($kind === 'creator')
            <select name="kategori" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) request('kategori') === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        @endif
        <div class="flex gap-2 {{ $kind === 'creator' ? 'lg:col-span-2' : 'lg:col-span-4' }} lg:justify-end">
            <x-button type="submit" size="sm" class="flex-1 lg:flex-initial">Terapkan</x-button>
            <x-button :href="route($prefix.'.index')" variant="outline" size="sm">Reset</x-button>
        </div>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="border-b border-line bg-cream-50/90 text-left text-xs font-bold uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">{{ $kind === 'umkm' ? 'Jenis usaha' : 'Kategori' }}</th>
                        <th class="px-5 py-3.5">Wilayah</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse($users as $u)
                        @php
                            $p = $kind === 'umkm' ? $u->umkmProfile : $u->talentProfile;
                            $displayName = $kind === 'umkm' ? ($p?->business_name ?? $u->name) : ($p?->display_name ?? $u->name);
                            $waUrl = whatsapp_url($p?->phone, 'Halo '.$displayName.', kami dari tim SambungKarya ingin menghubungi Anda.');
                        @endphp
                        <tr class="transition hover:bg-mint-50/35">
                            <td class="px-5 py-4">
                                <a href="{{ route($prefix.'.show', $u) }}" class="flex items-center gap-3 font-bold text-forest-900 hover:underline">
                                    <x-avatar :user="$u" size="size-10" class="!rounded-xl"/>
                                    <span class="min-w-0">
                                        <span class="block truncate">{{ $displayName }}</span>
                                        <span class="block truncate text-xs font-medium text-ink-600">{{ $u->email }}</span>
                                        @if($p?->phone)
                                            <span class="block truncate text-xs font-semibold text-forest-700">{{ $p->phone }}</span>
                                        @endif
                                    </span>
                                </a>
                            </td>
                            <td class="px-5 py-4 font-medium">{{ $kind === 'umkm' ? ($p?->businessType?->name ?? '-') : ($p?->category?->name ?? '-') }}</td>
                            <td class="px-5 py-4 text-ink-600">{{ $p?->region?->name ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <x-status-pill :tone="status_tone($u->status->value)" :label="$u->status->label()"/>
                                @if($kind === 'umkm' && $u->status->value === 'pending')
                                    <span class="mt-1 block text-[11px] font-bold {{ $p?->isComplete() ? 'text-forest-700' : 'text-accent-700' }}">
                                        {{ $p?->isComplete() ? 'Profil lengkap' : 'Profil belum lengkap' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm !min-h-[36px] border border-forest-700/30 bg-mint-50 !px-3.5 !text-xs text-forest-700 hover:bg-mint-100" title="Hubungi lewat WhatsApp">
                                            <x-icon name="message-circle" class="size-3.5"/>Hubungi
                                        </a>
                                    @endif
                                    @if($kind === 'creator')
                                        <x-warning-modal :user="$u"/>
                                    @endif
                                    @if($u->status->value === 'pending')
                                        <x-reject-modal :user="$u" button-class="btn btn-outline btn-sm !min-h-[36px] !px-3.5 !text-xs"/>
                                        <form method="POST" action="{{ route('admin.users.approve', $u) }}">@csrf<button class="btn btn-primary btn-sm !min-h-[36px] !px-3.5 !text-xs">Setujui</button></form>
                                    @elseif($u->status->value === 'suspended')
                                        <form method="POST" action="{{ route('admin.users.activate', $u) }}">@csrf<button class="btn btn-outline btn-sm !min-h-[36px] !px-3.5 !text-xs">Aktifkan</button></form>
                                    @elseif($u->status->value === 'verified')
                                        <x-confirm-form :action="route('admin.users.suspend', $u)" label="Nonaktifkan" title="Nonaktifkan akun ini?" text="Pengguna tidak bisa masuk sampai diaktifkan kembali." confirm="Ya, nonaktifkan" variant="danger"/>
                                    @endif
                                    <x-button :href="route($prefix.'.show', $u)" variant="outline" size="sm" icon="eye" class="!min-h-[36px] !px-3.5 !text-xs">Detail</x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8"><x-empty-state icon="users" title="Tidak ada data" text="Coba ubah kata kunci atau filter."/></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
