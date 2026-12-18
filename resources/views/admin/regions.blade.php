<x-layouts.admin title="Manajemen Wilayah">
    <div>
        <h1 class="text-3xl font-extrabold sm:text-4xl">Manajemen Wilayah</h1>
        <p class="mt-1 text-sm text-ink-600 sm:text-base">UMKM dilayani di wilayah bertanda "Layanan UMKM". Kreator boleh dari semua wilayah. Penanda layanan diubah di menu Pengaturan.</p>
    </div>

    <form method="POST" action="{{ route('admin.regions.store') }}" class="card mt-6 grid max-w-3xl gap-3 p-4 sm:grid-cols-[1fr_180px_auto] sm:items-end">
        @csrf
        <x-field name="name" label="Tambah wilayah" placeholder="Contoh: Kota Bandung" required/>
        <x-select-field name="type" label="Jenis" :options="['kota' => 'Kota', 'kabupaten' => 'Kabupaten']" placeholder="Pilih" required/>
        <x-button type="submit" icon="plus">Tambah</x-button>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-sm">
                <thead class="border-b border-line bg-cream-50/90 text-left text-xs font-bold uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-5 py-3.5">Wilayah</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">UMKM</th>
                        <th class="px-5 py-3.5">Kreator</th>
                        <th class="px-5 py-3.5">Aktif</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @foreach($regions as $r)
                        <tr class="transition hover:bg-mint-50/35">
                            <td class="px-5 py-3">
                                <input form="rf{{ $r->id }}" name="name" value="{{ $r->name }}" class="field !py-2 !text-sm" aria-label="Nama" required>
                                @if($r->is_umkm_area)<x-status-pill tone="success" label="Layanan UMKM" class="mt-1.5"/>@endif
                            </td>
                            <td class="px-5 py-3">
                                <select form="rf{{ $r->id }}" name="type" class="field !py-2 !text-sm" aria-label="Jenis">
                                    <option value="kota" @selected($r->type === 'kota')>Kota</option>
                                    <option value="kabupaten" @selected($r->type === 'kabupaten')>Kabupaten</option>
                                </select>
                            </td>
                            <td class="px-5 py-3 font-semibold">{{ $r->umkm_profiles_count }}</td>
                            <td class="px-5 py-3 font-semibold">{{ $r->talent_profiles_count }}</td>
                            <td class="px-5 py-3">
                                <label class="inline-flex min-h-[44px] items-center">
                                    <input form="rf{{ $r->id }}" type="checkbox" name="is_active" value="1" @checked($r->is_active) class="size-5 rounded border-line text-forest-700" aria-label="Aktif">
                                </label>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <button form="rf{{ $r->id }}" class="btn btn-outline btn-sm !min-h-[36px] !px-3.5 !text-xs">Simpan</button>
                                    @unless($r->is_umkm_area || $r->umkm_profiles_count || $r->talent_profiles_count)
                                        <x-confirm-form :action="route('admin.regions.destroy', $r)" method="DELETE" label="Hapus" variant="danger" title="Hapus wilayah?" confirm="Ya, hapus"/>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @foreach($regions as $r)
        <form id="rf{{ $r->id }}" method="POST" action="{{ route('admin.regions.update', $r) }}" class="hidden">@csrf @method('PUT')</form>
    @endforeach
</x-layouts.admin>
