@props(['latitude' => '', 'longitude' => '', 'lookupUrl' => '', 'required' => false])
<div x-data="interactiveMap({ initialLat: @js((string) ($latitude ?? '')), initialLng: @js((string) ($longitude ?? '')), lookupUrl: @js($lookupUrl) })"
     class="space-y-3 rounded-xl border border-line bg-cream-50 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-extrabold text-forest-900">
                Tentukan Lokasi di Peta Interaktif
                @if($required)<span class="text-accent-700" aria-hidden="true">*</span>@endif
            </p>
            <p class="text-xs text-ink-600">Klik di peta atau seret pin lokasi ke titik bangunan usaha. Gunakan mode Satelit untuk melihat atap &amp; jalan secara nyata.</p>
        </div>
        <div class="inline-flex rounded-lg border border-line bg-white p-1 text-xs font-bold" role="group" aria-label="Mode tampilan peta">
            <button type="button" @click="setMode('street')" :class="mode === 'street' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'" class="inline-flex min-h-[34px] items-center gap-1 rounded-md px-3 transition">
                <x-icon name="map" class="size-3.5"/>Peta Jalan
            </button>
            <button type="button" @click="setMode('satellite')" :class="mode === 'satellite' ? 'bg-forest-700 text-white' : 'text-ink-600 hover:text-forest-900'" class="inline-flex min-h-[34px] items-center gap-1 rounded-md px-3 transition">
                <x-icon name="globe" class="size-3.5"/>Satelit
            </button>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" @click="findAddressOnMap()" :disabled="searchingAddress" class="btn btn-outline btn-sm !bg-white">
            <x-icon name="search" class="size-4"/>
            <span x-text="searchingAddress ? 'Mencari alamat...' : 'Cari Alamat di Peta'"></span>
        </button>
    </div>

    <div>
        <label for="gmaps-paste" class="field-label !text-xs">Tempel link Google Maps (termasuk link Bagikan maps.app.goo.gl) atau koordinat</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <input id="gmaps-paste" type="text" x-model="mapPaste"
                   @input="onMapPasteInput()"
                   @paste="setTimeout(() => applyMapsInput(), 40)"
                   @keydown.enter.prevent="applyMapsInput()"
                   class="field !bg-white !py-2 !text-xs sm:flex-1"
                   placeholder="Contoh: -6.597147, 106.806039 atau https://maps.app.goo.gl/...">
            <button type="button" @click="applyMapsInput()" :disabled="parsingLink" class="btn btn-outline btn-sm shrink-0 !bg-white">
                <span x-text="parsingLink ? 'Memproses...' : 'Terapkan ke Peta'"></span>
            </button>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-line bg-mint-50">
        <div x-ref="mapBox" class="h-72 w-full sm:h-80" aria-label="Peta interaktif lokasi usaha"></div>
    </div>

    <p x-show="statusMsg" x-cloak class="text-xs font-semibold" :class="statusIsError ? 'text-danger' : 'text-forest-700'" x-text="statusMsg"></p>

    <div class="grid gap-3 pt-1 sm:grid-cols-2">
        <div>
            <label for="latitude" class="field-label !text-xs">Latitude</label>
            <input id="latitude" name="latitude" type="text" x-model="lat" @change="syncFromInputs()" class="field !bg-white !py-2 !text-xs tabular-nums" placeholder="Klik peta atau isi koordinat">
            @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="longitude" class="field-label !text-xs">Longitude</label>
            <input id="longitude" name="longitude" type="text" x-model="lng" @change="syncFromInputs()" class="field !bg-white !py-2 !text-xs tabular-nums" placeholder="Klik peta atau isi koordinat">
            @error('longitude')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div x-show="validCoords" x-cloak class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <span class="font-semibold text-forest-700">Titik terpilih: <span class="font-mono" x-text="lat + ', ' + lng"></span></span>
        <a :href="'https://www.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng)" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-bold text-forest-700 underline">
            <x-icon name="external-link" class="size-3.5"/>Cek titik di Google Maps
        </a>
    </div>
</div>
