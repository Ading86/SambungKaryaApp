<x-layouts.auth title="Pilih peran" heading="Satu langkah lagi" subtitle="Anda masuk dengan Google. Lengkapi data dan pilih peran Anda di SambungKarya.">
    <form method="POST" action="{{ route('auth.role.store') }}" x-data="{ role: '{{ old('role', 'umkm') }}' }" class="space-y-4">@csrf
        <div class="grid grid-cols-2 gap-3">
            @foreach([['umkm','Pemilik Usaha','store'],['talent','Kreator','palette']] as [$v,$t,$i])
                <label class="cursor-pointer"><input type="radio" name="role" value="{{ $v }}" x-model="role" class="peer sr-only">
                    <span class="flex min-h-[44px] flex-col gap-1 rounded-2xl border-2 border-line bg-white p-4 peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500"><x-icon :name="$i" class="size-6 text-forest-700"/><span class="font-extrabold">{{ $t }}</span></span></label>
            @endforeach
        </div>
        @error('role')<p class="field-error">{{ $message }}</p>@enderror
        <x-field name="name" label="Nama lengkap" required autocomplete="name" value="{{ old('name', $googleName ?? '') }}" placeholder="Contoh: Siti Rahmawati"/>
        <div x-show="role === 'umkm'" x-cloak class="space-y-4">
            <x-field name="business_name" label="Nama usaha" placeholder="Contoh: Roti Lestari" x-bind:required="role === 'umkm'"/>
            <x-select-field name="business_type_id" label="Jenis usaha" :options="$businessTypes->pluck('name', 'id')"/>
            <x-select-field name="region_id" label="Lokasi usaha" :options="$umkmRegions->pluck('name', 'id')" placeholder="Kota atau Kabupaten Bogor"/>
            <x-field name="phone" label="Nomor telepon / WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric autocomplete="tel" placeholder="0812xxxxxxxx" x-bind:required="role === 'umkm'" hint="Hanya angka, maksimal 13 digit. Wajib diisi agar admin dapat menghubungi via WhatsApp."/>
        </div>
        <x-button type="submit" class="w-full" arrow>Lanjutkan</x-button>
    </form>
</x-layouts.auth>
