<div class="space-y-4">
    <div class="flex items-center gap-4"><x-avatar :user="auth()->user()" size="size-20" class="text-2xl"/>
        <div class="flex-1"><label for="avatar" class="field-label">Foto profil</label>
            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="field !p-2 file:mr-3 file:rounded-full file:border-0 file:bg-mint-100 file:px-4 file:py-2 file:font-bold file:text-forest-700">
            <p class="field-hint">JPG, PNG, atau WebP, maksimal 2 MB.</p>@error('avatar')<p class="field-error">{{ $message }}</p>@enderror</div></div>
    <x-field name="display_name" label="Nama tampilan" required value="{{ old('display_name', $profile->display_name) }}"/>
    <x-field name="tagline" label="Tagline" placeholder="Contoh: Video singkat yang menjual" value="{{ old('tagline', $profile->tagline) }}" hint="Satu kalimat tentang keahlian Anda."/>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-select-field name="region_id" label="Kota / wilayah asal" required :options="$regions->pluck('name', 'id')" :selected="$profile->region_id"/>
        <x-field name="phone" label="Nomor WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric autocomplete="tel" required placeholder="0812xxxxxxxx" value="{{ old('phone', $profile->phone) }}" hint="Hanya angka, maksimal 13 digit. Untuk koordinasi admin saat kendala proyek."/>
    </div>
</div>
