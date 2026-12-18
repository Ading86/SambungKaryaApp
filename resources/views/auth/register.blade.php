<x-layouts.auth title="Daftar" heading="Mulai bergabung" subtitle="Pilih peran Anda. Pendaftaran gratis.">
    <form method="POST" action="{{ route('register') }}" x-data="{ role: '{{ old('role', $role) }}' }" class="space-y-4">@csrf
        <fieldset>
            <legend class="field-label">Saya ingin mendaftar sebagai</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach([['umkm','Pemilik Usaha','store','Cari kreator untuk usaha saya'],['talent','Kreator','palette','Cari proyek dari UMKM']] as [$v,$t,$i,$d])
                    <label class="relative cursor-pointer">
                        <input type="radio" name="role" value="{{ $v }}" x-model="role" class="peer sr-only">
                        <span class="flex min-h-[44px] flex-col gap-1 rounded-2xl border-2 border-line bg-white p-4 transition peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500">
                            <x-icon :name="$i" class="size-6 text-forest-700"/><span class="font-extrabold">{{ $t }}</span><span class="text-xs text-ink-600">{{ $d }}</span></span>
                    </label>
                @endforeach
            </div>
            @error('role')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>
        <x-field name="name" label="Nama lengkap" required autocomplete="name"/>
        <div x-show="role === 'umkm'" x-cloak x-transition class="space-y-4">
            <x-field name="business_name" label="Nama usaha" placeholder="Contoh: Roti Lestari" x-bind:required="role === 'umkm'"/>
            <x-select-field name="business_type_id" label="Jenis usaha" :options="$businessTypes->pluck('name', 'id')"/>
            <x-select-field name="region_id" label="Lokasi usaha" :options="$umkmRegions->pluck('name', 'id')" placeholder="Kota atau Kabupaten Bogor"/>
            <x-field name="phone" label="Nomor telepon / WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric autocomplete="tel" placeholder="0812xxxxxxxx" x-bind:required="role === 'umkm'" hint="Hanya angka, maksimal 13 digit. Wajib diisi agar admin dapat menghubungi via WhatsApp."/>
            <p class="field-hint -mt-2">Saat ini SambungKarya melayani UMKM di Kota dan Kabupaten Bogor.</p>
        </div>
        <x-field name="email" label="Email" type="email" required autocomplete="username"/>
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" hint="Minimal 8 karakter."/>
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password"/>
        <x-button type="submit" class="w-full" arrow>Buat akun</x-button>
    </form>
    <div class="my-6 flex items-center gap-3 text-sm text-ink-600"><span class="h-px flex-1 bg-line"></span>atau<span class="h-px flex-1 bg-line"></span></div>
    <a href="{{ route('auth.google') }}" class="btn btn-outline w-full !border-line !text-forest-900 hover:!bg-mint-50">
        <img src="{{ asset_image('google-logo') }}" alt="" width="24" height="24" decoding="async" class="size-6" aria-hidden="true">
        Daftar dengan Google
    </a>
    <p class="mt-6 text-center text-sm text-ink-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-forest-700 underline underline-offset-4">Masuk</a></p>
</x-layouts.auth>
