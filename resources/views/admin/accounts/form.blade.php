<x-layouts.admin :title="($u ? 'Ubah ' : 'Tambah ').$single">
    <a href="{{ $u ? route($prefix.'.show', $u) : route($prefix.'.index') }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>{{ $u ? 'Kembali ke Detail' : $title }}</a>
    <h1 class="mt-3 text-3xl font-extrabold text-forest-900">{{ $u ? 'Ubah' : 'Tambah' }} {{ $single }}</h1>

    <form method="POST"
          action="{{ $u ? route($prefix.'.update', $u) : route($prefix.'.store') }}"
          enctype="multipart/form-data"
          @if($kind === 'umkm')
              x-data="{
                  fileName: '',
                  storePhotoName: '',
                  storePreview: @js($p?->store_photo_path ? Storage::disk('public')->url($p->store_photo_path) : ''),
                  pickStorePhoto(e) {
                      const f = e.target.files[0];
                      if (!f) return;
                      this.storePhotoName = f.name;
                      if (f.type.startsWith('image/')) {
                          this.storePreview = URL.createObjectURL(f);
                      }
                  }
              }"
          @else
              x-data="{
                  avatarName: '',
                  avatarPreview: @js($u?->avatar_path ? Storage::disk('public')->url($u->avatar_path) : ''),
                  pickAvatar(e) {
                      const f = e.target.files[0];
                      if (!f) return;
                      this.avatarName = f.name;
                      if (f.type.startsWith('image/')) {
                          this.avatarPreview = URL.createObjectURL(f);
                      }
                  }
              }"
          @endif
          class="card mt-5 max-w-2xl space-y-5 p-6">
        @csrf @if($u) @method('PUT') @endif

        @if($kind === 'umkm')
            {{-- Logo Usaha --}}
            <div class="flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-cream-50 p-4">
                @if($p?->logo_path)
                    <img src="{{ Storage::disk('public')->url($p->logo_path) }}" alt="Logo {{ $p->business_name }}" loading="lazy" decoding="async" class="size-20 shrink-0 rounded-2xl object-cover">
                @else
                    <span class="inline-flex size-20 shrink-0 items-center justify-center rounded-2xl bg-mint-100 text-forest-700"><x-icon name="store" class="size-8"/></span>
                @endif
                <div class="min-w-0 flex-1">
                    <span class="field-label">Logo usaha <span class="font-normal text-ink-600">(opsional)</span></span>
                    <label for="logo" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-dashed border-forest-700/35 bg-white px-3.5 py-2 text-sm transition hover:border-forest-700 hover:bg-mint-50">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                            <x-icon name="upload" class="size-3.5"/>
                        </span>
                        <span class="min-w-0 flex-1 truncate text-xs font-semibold" :class="fileName ? 'text-forest-900' : 'text-ink-600'" x-text="fileName || 'Pilih logo (JPG, PNG, WEBP)...'"></span>
                        <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''">
                    </label>
                    @error('logo')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Identitas Pemilik & Kata Sandi --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" label="Nama pemilik" required value="{{ old('name', $u?->name) }}"/>
                <x-field name="email" label="Email" type="email" required value="{{ old('email', $u?->email) }}"/>
            </div>
            <x-field name="password" label="Kata sandi" type="password" :required="! $u" autocomplete="new-password" :hint="$u ? 'Kosongkan bila tidak ingin mengubah kata sandi akun ini.' : 'Minimal 8 karakter.'"/>

            {{-- Nama Usaha & Deskripsi Usaha tepat di bawahnya --}}
            <x-field name="business_name" label="Nama usaha" required value="{{ old('business_name', $p?->business_name) }}"/>

            <div>
                <label class="field-label" for="description">Deskripsi usaha <span class="text-accent-700" aria-hidden="true">*</span></label>
                <textarea id="description" name="description" rows="3" required minlength="10" maxlength="1500" class="field" placeholder="Ceritakan produk, layanan utama, dan ciri khas usaha...">{{ old('description', $p?->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-select-field name="business_type_id" label="Jenis usaha" required :options="$types->pluck('name', 'id')" :selected="$p?->business_type_id"/>
                <x-select-field name="region_id" label="Wilayah (Kota/Kab. Bogor)" required :options="$regions->pluck('name', 'id')" :selected="$p?->region_id"/>
            </div>

            <x-field name="phone" label="Telepon / WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric required placeholder="0812xxxxxxxx" value="{{ old('phone', $p?->phone) }}" hint="Hanya angka, maksimal 13 digit."/>

            {{-- Alamat Lengkap (Textarea) --}}
            <div>
                <label class="field-label" for="address">Alamat lengkap usaha <span class="text-accent-700" aria-hidden="true">*</span></label>
                <textarea id="address" name="address" rows="3" required minlength="10" maxlength="500" class="field" placeholder="Contoh: Jl. Raya Pajajaran No. 10, RT 02/RW 05, Kel. Bantarjati, Kec. Bogor Utara, Kota Bogor">{{ old('address', $p?->address) }}</textarea>
                @error('address')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            {{-- Peta Interaktif Lokasi Usaha (Peta Jalan & Mode Satelit) --}}
            <x-map-picker :latitude="old('latitude', $p?->latitude ?? '')" :longitude="old('longitude', $p?->longitude ?? '')" :lookup-url="route('admin.lookup-location')" :required="false"/>

            {{-- Upload / Ganti Foto Toko --}}
            <div class="space-y-3 rounded-xl border border-line bg-cream-50 p-4">
                <div>
                    <label for="store_photo" class="field-label !mb-0">Foto Toko / Tempat Usaha</label>
                    <p class="mt-0.5 text-xs text-ink-600">Unggah atau ganti foto tempat usaha UMKM (JPG, PNG, WebP, maksimal 3 MB).</p>
                </div>

                <label for="store_photo" class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded-xl border border-dashed border-forest-700/40 bg-white px-4 py-3 text-sm transition hover:border-forest-700 hover:bg-mint-50">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                        <x-icon name="camera" class="size-5"/>
                    </span>
                    <span class="min-w-0 flex-1 truncate text-xs font-bold" :class="storePhotoName ? 'text-forest-900' : 'text-ink-600'" x-text="storePhotoName || (storePreview ? 'Ganti foto toko...' : 'Pilih foto toko / tempat usaha...')"></span>
                    <input id="store_photo" type="file" name="store_photo" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickStorePhoto($event)">
                </label>
                @error('store_photo')<p class="field-error">{{ $message }}</p>@enderror

                <template x-if="storePreview">
                    <div class="overflow-hidden rounded-xl border border-line bg-white p-2">
                        <img :src="storePreview" alt="Pratinjau foto toko usaha" decoding="async" class="max-h-60 w-full rounded-lg object-cover">
                    </div>
                </template>
            </div>
        @else
            {{-- Foto Profil Kreator --}}
            <div class="flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-cream-50 p-4">
                <template x-if="avatarPreview">
                    <img :src="avatarPreview" alt="Foto profil {{ $p?->display_name ?? $u?->name ?? 'kreator' }}" decoding="async" class="size-20 shrink-0 rounded-2xl object-cover">
                </template>
                <template x-if="!avatarPreview">
                    <span class="inline-flex size-20 shrink-0 items-center justify-center rounded-2xl bg-mint-100 text-forest-700"><x-icon name="user-round" class="size-8"/></span>
                </template>
                <div class="min-w-0 flex-1">
                    <span class="field-label">Foto profil <span class="font-normal text-ink-600">(opsional)</span></span>
                    <label for="avatar" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-dashed border-forest-700/35 bg-white px-3.5 py-2 text-sm transition hover:border-forest-700 hover:bg-mint-50">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                            <x-icon name="upload" class="size-3.5"/>
                        </span>
                        <span class="min-w-0 flex-1 truncate text-xs font-semibold" :class="avatarName ? 'text-forest-900' : 'text-ink-600'" x-text="avatarName || 'Pilih foto profil (JPG, PNG, WEBP, maks. 2 MB)...'"></span>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickAvatar($event)">
                    </label>
                    @error('avatar')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Bagian 1: Identitas & Akun --}}
            <div class="space-y-4">
                <h2 class="border-b border-line pb-2 text-base font-extrabold text-forest-900">Identitas &amp; Akun</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="name" label="Nama tampilan / kreator" required value="{{ old('name', $p?->display_name ?: $u?->name) }}"/>
                    <x-field name="username" label="Username profil publik" placeholder="contoh-kreator" value="{{ old('username', $p?->username) }}" :hint="$u ? 'Huruf kecil, angka, dan tanda hubung.' : 'Kosongkan untuk dibuat otomatis.'"/>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="email" label="Email" type="email" required value="{{ old('email', $u?->email) }}"/>
                    <x-field name="password" label="Kata sandi" type="password" :required="! $u" autocomplete="new-password" :hint="$u ? 'Kosongkan bila tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.'"/>
                </div>
                <x-field name="tagline" label="Tagline" placeholder="Contoh: Video singkat yang menjual" value="{{ old('tagline', $p?->tagline) }}" hint="Satu kalimat tentang keahlian kreator."/>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select-field name="region_id" label="Kota / wilayah asal" required :options="$regions->pluck('name', 'id')" :selected="$p?->region_id"/>
                    <x-field name="phone" label="Nomor WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric value="{{ old('phone', $p?->phone) }}" placeholder="0812xxxxxxxx" hint="Hanya angka, maksimal 13 digit."/>
                </div>
            </div>

            {{-- Bagian 2: Keahlian & Tentang --}}
            <div class="space-y-4 pt-2">
                <h2 class="border-b border-line pb-2 text-base font-extrabold text-forest-900">Keahlian &amp; Tentang Kreator</h2>
                <fieldset>
                    <legend class="field-label">Kategori utama <span class="text-accent-700" aria-hidden="true">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach($categories as $c)
                            <label class="cursor-pointer">
                                <input type="radio" name="category_id" value="{{ $c->id }}" @checked((string) old('category_id', $p?->category_id) === (string) $c->id) required class="peer sr-only">
                                <span class="flex min-h-[44px] flex-col gap-1 rounded-2xl border-2 border-line bg-white p-4 peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500">
                                    <x-icon :name="$c->icon" class="size-6 text-forest-700"/>
                                    <span class="font-extrabold">{{ $c->name }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>

                <x-field name="skills_text" label="Keahlian & alat" placeholder="Canva, CapCut, Figma" value="{{ old('skills_text', implode(', ', $p?->skills ?? [])) }}" hint="Pisahkan dengan koma. Maksimal 10."/>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="experience_years" label="Pengalaman (tahun)" type="number" min="0" max="50" value="{{ old('experience_years', $p?->experience_years ?? 0) }}"/>
                    <x-select-field name="availability" label="Ketersediaan" :options="['open' => 'Tersedia menerima proyek', 'busy' => 'Sedang sibuk']" :selected="old('availability', $p?->availability ?? 'open')"/>
                </div>

                <div>
                    <label for="bio" class="field-label">Tentang kreator (Bio)</label>
                    <textarea id="bio" name="bio" rows="4" maxlength="1500" class="field" placeholder="Ceritakan pengalaman singkat dan gaya kerja kreator...">{{ old('bio', $p?->bio) }}</textarea>
                    @error('bio')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Bagian 3: Tautan Sosial --}}
            <div class="space-y-4 pt-2">
                <h2 class="border-b border-line pb-2 text-base font-extrabold text-forest-900">Tautan Sosial</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'behance' => 'Behance', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'website' => 'Situs web'] as $sk => $sl)
                        <div>
                            <x-field :name="'social_links['.$sk.']'" :label="$sl" type="url" placeholder="https://" value="{{ old('social_links.'.$sk, $p?->social_links[$sk] ?? '') }}"/>
                            @error('social_links.'.$sk)<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap gap-2 pt-1">
            <x-button type="submit">Simpan Perubahan</x-button>
            <x-button :href="$u ? route($prefix.'.show', $u) : route($prefix.'.index')" variant="outline">Batal</x-button>
        </div>
    </form>
</x-layouts.admin>
