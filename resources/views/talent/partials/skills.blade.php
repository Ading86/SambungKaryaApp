<div class="space-y-4">
    <fieldset><legend class="field-label">Kategori utama <span class="text-accent-700" aria-hidden="true">*</span></legend>
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach($categories as $c)
                <label class="cursor-pointer"><input type="radio" name="category_id" value="{{ $c->id }}" @checked((string) old('category_id', $profile->category_id) === (string) $c->id) required class="peer sr-only">
                    <span class="flex min-h-[44px] flex-col gap-1 rounded-2xl border-2 border-line bg-white p-4 peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500"><x-icon :name="$c->icon" class="size-6 text-forest-700"/><span class="font-extrabold">{{ $c->name }}</span></span></label>
            @endforeach
        </div>
        <p class="field-hint">Pilih satu. Anda hanya bisa melamar proyek di kategori ini.</p>@error('category_id')<p class="field-error">{{ $message }}</p>@enderror</fieldset>
    <x-field name="skills_text" label="Keahlian & alat" placeholder="Canva, CapCut, Figma" value="{{ old('skills_text', implode(', ', $profile->skills ?? [])) }}" hint="Pisahkan dengan koma. Maksimal 10."/>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="experience_years" label="Pengalaman (tahun)" type="number" min="0" max="50" value="{{ old('experience_years', $profile->experience_years) }}"/>
        <x-select-field name="availability" label="Ketersediaan" :options="['open' => 'Tersedia menerima proyek', 'busy' => 'Sedang sibuk']" :selected="$profile->availability" placeholder="Pilih"/>
    </div>
    <div><label for="bio" class="field-label">Tentang saya</label>
        <textarea id="bio" name="bio" rows="4" maxlength="1500" class="field" placeholder="Ceritakan pengalaman singkat dan gaya kerja Anda.">{{ old('bio', $profile->bio) }}</textarea>@error('bio')<p class="field-error">{{ $message }}</p>@enderror</div>
</div>
