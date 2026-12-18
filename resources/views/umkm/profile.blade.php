<x-layouts.umkm title="Profil Bisnis">
    <div class="border-b border-line pb-5">
        <h1 class="text-2xl font-extrabold sm:text-3xl">Profil &amp; Data UMKM</h1>
        <p class="mt-1 text-sm text-ink-600 sm:text-base">Lengkapi data usaha, alamat lengkap, titik lokasi di peta interaktif, dan foto toko untuk verifikasi admin.</p>
    </div>

    <div class="mt-6 max-w-2xl space-y-6">
        {{-- Ringkasan Kelengkapan Profil UMKM --}}
        <section class="card p-5" aria-label="Status kelengkapan profil">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-extrabold text-forest-900">Kelengkapan Verifikasi Usaha</p>
                <x-status-pill :tone="status_tone($user->status->value)" :label="$user->status->label()"/>
            </div>
            @php
                $checklist = [
                    ['Identitas pemilik & email', filled($user->name) && filled($user->email)],
                    ['Nama, jenis, & wilayah usaha', filled($profile->business_name) && $profile->business_type_id && $profile->region_id],
                    ['Deskripsi usaha', filled($profile->description)],
                    ['Nomor telepon / WhatsApp', filled($profile->phone)],
                    ['Alamat lengkap usaha', filled($profile->address)],
                    ['Titik lokasi pada peta', $profile->hasCoordinates()],
                    ['Foto toko / tempat usaha', filled($profile->store_photo_path)],
                ];
            @endphp
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach($checklist as [$itemLabel, $done])
                    <li class="flex items-center gap-2 text-xs font-semibold {{ $done ? 'text-forest-700' : 'text-accent-700' }}">
                        <x-icon :name="$done ? 'circle-check' : 'clock'" class="size-4 shrink-0"/>
                        <span>{{ $itemLabel }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Form 0 (Bagian Atas): Preferensi Notifikasi Email --}}
        <form method="POST" action="{{ route('account.preferences') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                <div>
                    <h2 class="text-lg font-extrabold text-forest-900">Notifikasi Email</h2>
                    <p class="mt-0.5 text-xs text-ink-600">Tujuan notifikasi: <span class="font-semibold text-forest-900">{{ $user->email }}</span></p>
                </div>
                <span class="rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $user->notify_email ? 'Aktif' : 'Nonaktif' }}</span>
            </div>

            <label class="flex min-h-[44px] cursor-pointer items-start gap-3">
                <input type="checkbox" name="notify_email" value="1" @checked($user->notify_email) class="mt-1 size-5 rounded border-line text-forest-700">
                <span class="text-sm leading-relaxed text-forest-900">Kirim email saat ada lamaran baru, verifikasi akun, pembayaran, hasil kerja dikirim, dan pembaruan kolaborasi. Notifikasi di dalam aplikasi tetap aktif.</span>
            </label>

            <div>
                <x-button type="submit" variant="outline" size="sm">Simpan Preferensi</x-button>
            </div>
        </form>

        {{-- Form 1: Edit Profil & Data UMKM (tanpa kata sandi) --}}
        <form method="POST" action="{{ route('umkm.profile.update') }}" enctype="multipart/form-data"
              x-data="{
                  fileName: '',
                  logoPreview: @js($profile->logo_path ? Storage::disk('public')->url($profile->logo_path) : ''),
                  storePhotoName: '',
                  storePreview: @js($profile->store_photo_path ? Storage::disk('public')->url($profile->store_photo_path) : ''),
                  pickLogo(e) {
                      const f = e.target.files[0];
                      this.fileName = f ? f.name : '';
                      if (f && f.type.startsWith('image/')) {
                          this.logoPreview = URL.createObjectURL(f);
                      }
                  },
                  pickStorePhoto(e) {
                      const f = e.target.files[0];
                      if (!f) return;
                      this.storePhotoName = f.name;
                      if (f.type.startsWith('image/')) {
                          this.storePreview = URL.createObjectURL(f);
                      }
                  }
              }"
              class="card space-y-5 p-6">
            @csrf @method('PUT')

            <div class="border-b border-line pb-3">
                <h2 class="text-lg font-extrabold text-forest-900">Data Pemilik &amp; Usaha</h2>
                <p class="mt-0.5 text-xs text-ink-600">Pastikan deskripsi usaha, alamat, titik peta, dan foto toko sesuai keadaan nyata agar verifikasi disetujui.</p>
            </div>

            {{-- Logo Usaha --}}
            <div class="flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-cream-50 p-4">
                <template x-if="logoPreview">
                    <img :src="logoPreview" alt="Logo {{ $profile->business_name }}" decoding="async" class="size-20 shrink-0 rounded-2xl border border-line bg-white object-contain p-1">
                </template>
                <template x-if="!logoPreview">
                    <span class="inline-flex size-20 shrink-0 items-center justify-center rounded-2xl bg-mint-100 text-forest-700"><x-icon name="store" class="size-8"/></span>
                </template>
                <div class="min-w-0 flex-1">
                    <span class="field-label">Logo usaha <span class="font-normal text-ink-600">(opsional)</span></span>
                    <label for="logo" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-dashed border-forest-700/35 bg-white px-3.5 py-2 text-sm transition hover:border-forest-700 hover:bg-mint-50">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                            <x-icon name="upload" class="size-3.5"/>
                        </span>
                        <span class="min-w-0 flex-1 truncate text-xs font-semibold" :class="fileName ? 'text-forest-900' : 'text-ink-600'" x-text="fileName || 'Pilih logo (JPG, PNG, WEBP)...'"></span>
                        <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickLogo($event)">
                    </label>
                    @error('logo')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Identitas Pemilik --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" label="Nama pemilik" required value="{{ old('name', $user->name) }}"/>
                <x-field name="email" label="Email" type="email" required value="{{ old('email', $user->email) }}"/>
            </div>

            {{-- Nama Usaha + Deskripsi Usaha tepat di bawahnya --}}
            <x-field name="business_name" label="Nama usaha" required value="{{ old('business_name', $profile->business_name) }}"/>

            <div>
                <label for="description" class="field-label">Deskripsi usaha <span class="text-accent-700" aria-hidden="true">*</span></label>
                <textarea id="description" name="description" rows="3" required minlength="10" maxlength="1500" class="field" placeholder="Ceritakan produk, layanan utama, dan ciri khas usaha Anda...">{{ old('description', $profile->description) }}</textarea>
                <p class="field-hint">Minimal 10 karakter agar kreator dan admin memahami bidang usaha Anda.</p>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-select-field name="business_type_id" label="Jenis usaha" required :options="$types->pluck('name', 'id')" :selected="$profile->business_type_id"/>
                <x-select-field name="region_id" label="Wilayah (Kota/Kab. Bogor)" required :options="$regions->pluck('name', 'id')" :selected="$profile->region_id" placeholder="Kota atau Kabupaten Bogor"/>
            </div>

            <x-field name="phone" label="Telepon / WhatsApp" type="tel" inputmode="numeric" maxlength="13" pattern="[0-9]*" data-phone-numeric required autocomplete="tel" placeholder="0812xxxxxxxx" value="{{ old('phone', $profile->phone) }}" hint="Hanya angka, maksimal 13 digit."/>

            {{-- Alamat Lengkap (Textarea lebar, tepat sebelum Peta Interaktif) --}}
            <div>
                <label for="address" class="field-label">Alamat lengkap usaha <span class="text-accent-700" aria-hidden="true">*</span></label>
                <textarea id="address" name="address" rows="3" required minlength="10" maxlength="500" class="field" placeholder="Contoh: Jl. Raya Pajajaran No. 10, RT 02/RW 05, Kel. Bantarjati, Kec. Bogor Utara, Kota Bogor">{{ old('address', $profile->address) }}</textarea>
                <p class="field-hint">Tulis nama jalan, nomor bangunan, patokan sekitar, dan kecamatan agar sinkron dengan titik peta di bawah.</p>
                @error('address')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            {{-- Peta Interaktif Lokasi Usaha (Peta Jalan & Mode Satelit) --}}
            <x-map-picker :latitude="old('latitude', $profile->latitude ?? '')" :longitude="old('longitude', $profile->longitude ?? '')" :lookup-url="route('umkm.profile.lookup')" :required="true"/>

            {{-- Upload Foto Toko / Tempat Usaha (setelah memilih lokasi peta) --}}
            <div class="space-y-3 rounded-xl border border-line bg-cream-50 p-4">
                <div>
                    <label for="store_photo" class="field-label !mb-0">Foto Toko / Tempat Usaha (Bukti Lokasi) <span class="text-accent-700" aria-hidden="true">*</span></label>
                    <p class="mt-0.5 text-xs text-ink-600">Unggah foto bagian depan toko, gerai, atau tempat produksi usaha Anda (JPG, PNG, WebP, maksimal 3 MB).</p>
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

            <div class="pt-1">
                <x-button type="submit">{{ $user->isRejected() ? 'Simpan & Ajukan Verifikasi Ulang' : 'Simpan Profil UMKM' }}</x-button>
            </div>
        </form>

        {{-- Form 2: Ubah Kata Sandi (terpisah sendiri di bawahnya) --}}
        <form method="POST" action="{{ route('account.password') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')

            <div class="border-b border-line pb-3">
                <h2 class="text-lg font-extrabold text-forest-900">{{ $user->hasPassword() ? 'Ubah Kata Sandi' : 'Buat Kata Sandi' }}</h2>
                <p class="mt-0.5 text-xs text-ink-600">
                    @if($user->hasPassword())
                        Form ini khusus untuk mengganti kata sandi akun Anda.
                    @else
                        Anda masuk dengan Google. Buat kata sandi agar bisa masuk juga menggunakan email.
                    @endif
                </p>
            </div>

            @if($user->hasPassword())
                <x-field name="current_password" label="Kata sandi saat ini" type="password" required autocomplete="current-password"/>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" hint="Minimal 8 karakter."/>
                <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" required autocomplete="new-password"/>
            </div>

            <div class="pt-1">
                <x-button type="submit" variant="outline">Simpan Kata Sandi</x-button>
            </div>
        </form>
    </div>
</x-layouts.umkm>
