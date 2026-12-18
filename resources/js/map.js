import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Pin kustom SVG agar tajam di layar Retina dan bebas masalah path asset Vite
const createPinIcon = () => L.divIcon({
    className: 'sk-map-pin',
    html: `<div style="width:34px;height:42px;display:flex;align-items:center;justify-content:center;filter:drop-shadow(0 3px 6px rgba(15,59,43,0.35));">
        <svg viewBox="0 0 28 36" width="32" height="40" xmlns="http://www.w3.org/2000/svg">
            <path d="M14 0C6.27 0 0 6.27 0 14c0 9.6 12.2 20.6 13.1 21.4a1.35 1.35 0 0 0 1.8 0C15.8 34.6 28 23.6 28 14 28 6.27 21.73 0 14 0Z" fill="#0F3B2B"/>
            <circle cx="14" cy="13.5" r="5.5" fill="#F58A2E" stroke="#FFFFFF" stroke-width="2"/>
        </svg>
    </div>`,
    iconSize: [34, 42],
    iconAnchor: [17, 40],
    popupAnchor: [0, -36],
});

/** Parse koordinat dari string/URL di sisi klien (desimal & DMS). */
const extractCoordsLocal = (raw) => {
    let v = String(raw || '').trim();
    if (!v) return null;
    try { v = decodeURIComponent(v.replace(/&amp;/g, '&')); } catch { /* ignore malformed % */ }

    // 1. Format DMS: 6°35'49.7"S 106°48'21.7"E
    const dms = v.match(/(\d{1,2})\s*[°º]\s*(\d{1,2})\s*['’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["”″]?\s*([NS])[\s,;]+(\d{1,3})\s*[°º]\s*(\d{1,2})\s*['’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["”″]?\s*([EW])/i);
    if (dms) {
        const lat = (Number(dms[1]) + Number(dms[2]) / 60 + Number(dms[3].replace(',', '.')) / 3600) * (dms[4].toUpperCase() === 'S' ? -1 : 1);
        const lng = (Number(dms[5]) + Number(dms[6]) / 60 + Number(dms[7].replace(',', '.')) / 3600) * (dms[8].toUpperCase() === 'W' ? -1 : 1);
        if (Math.abs(lat) <= 90 && Math.abs(lng) <= 180) return [lat, lng];
    }

    // 2. Pola URL & koordinat desimal Google Maps
    const patterns = [
        /!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/,
        /@(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)/,
        /[?&](?:q|ll|center|destination|query)=\+?(-?\d{1,3}\.\d+)(?:,|\s)\+?(-?\d{1,3}\.\d+)/i,
        /\/maps\/(?:search|place|dir)\/(?:[^/]*\/)?\+?(-?\d{1,3}\.\d+),\+?(-?\d{1,3}\.\d+)/i,
        /(-?\d{1,2}\.\d{3,})[\s,;]+\+?(-?\d{1,3}\.\d{3,})/,
    ];
    for (const p of patterns) {
        const m = v.match(p);
        if (m) {
            const la = Number(m[1]), ln = Number(m[2]);
            if (Math.abs(la) <= 90 && Math.abs(ln) <= 180 && !(la === 0 && ln === 0)) {
                return [la, ln];
            }
        }
    }

    return null;
};

/**
 * Komponen AlpineJS peta interaktif (Peta Jalan & Mode Satelit).
 * Mendukung geser pin / klik peta, GPS perangkat, pencarian alamat server-side,
 * dan parse teks/short link Google Maps (termasuk maps.app.goo.gl).
 */
window.interactiveMap = ({ initialLat = '', initialLng = '', readonly = false, lookupUrl = '' } = {}) => ({
    lat: initialLat !== null && initialLat !== '' ? String(initialLat) : '',
    lng: initialLng !== null && initialLng !== '' ? String(initialLng) : '',
    mode: 'street',
    mapPaste: '',
    statusMsg: '',
    statusIsError: false,
    loadingGps: false,
    searchingAddress: false,
    parsingLink: false,
    _map: null,
    _marker: null,
    _streetLayer: null,
    _satGroup: null,

    get validCoords() {
        const a = Number(this.lat);
        const b = Number(this.lng);
        return this.lat !== '' && this.lng !== '' && !Number.isNaN(a) && !Number.isNaN(b)
            && Math.abs(a) <= 90 && Math.abs(b) <= 180;
    },

    init() {
        this.$nextTick(() => {
            const el = this.$refs.mapBox;
            if (!el || this._map) return;

            const has = this.validCoords;
            const center = has ? [Number(this.lat), Number(this.lng)] : [-6.597147, 106.806039];
            const zoom = has ? 17 : 13;

            this._map = L.map(el, {
                center,
                zoom,
                scrollWheelZoom: true,
            });

            this._streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            });

            const satImagery = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri Satelit',
            });
            const satLabels = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                opacity: 0.85,
            });
            this._satGroup = L.layerGroup([satImagery, satLabels]);

            this._streetLayer.addTo(this._map);

            if (has) {
                this.placeMarker(center[0], center[1], false);
            }

            if (!readonly) {
                this._map.on('click', (e) => {
                    this.placeMarker(e.latlng.lat, e.latlng.lng, true);
                    this.setStatus('Pin dipindahkan ke titik yang Anda pilih. Geser pin untuk penyesuaian lebih presisi.');
                });
            }

            setTimeout(() => this._map?.invalidateSize(), 200);
        });
    },

    setStatus(msg, isError = false) {
        this.statusMsg = msg;
        this.statusIsError = isError;
    },

    setMode(next) {
        if (!this._map || this.mode === next) return;
        this.mode = next;
        if (next === 'satellite') {
            this._map.removeLayer(this._streetLayer);
            this._satGroup.addTo(this._map);
        } else {
            this._map.removeLayer(this._satGroup);
            this._streetLayer.addTo(this._map);
        }
    },

    placeMarker(lat, lng, pan = true) {
        const a = Number(lat);
        const b = Number(lng);
        if (Number.isNaN(a) || Number.isNaN(b)) return;

        this.lat = a.toFixed(7);
        this.lng = b.toFixed(7);

        if (!this._map) return;

        if (!this._marker) {
            this._marker = L.marker([a, b], {
                draggable: !readonly,
                icon: createPinIcon(),
            }).addTo(this._map);

            if (!readonly) {
                this._marker.on('dragend', () => {
                    const pos = this._marker.getLatLng();
                    this.lat = pos.lat.toFixed(7);
                    this.lng = pos.lng.toFixed(7);
                    this.setStatus('Koordinat diperbarui sesuai posisi pin terbaru.');
                });
            }
        } else {
            this._marker.setLatLng([a, b]);
        }

        if (pan) {
            this._map.setView([a, b], Math.max(this._map.getZoom(), 17), { animate: true });
        }
    },

    syncFromInputs() {
        if (this.validCoords) {
            this.placeMarker(Number(this.lat), Number(this.lng), true);
            this.setStatus('Pin dipindahkan ke koordinat yang Anda masukkan.');
        }
    },

    onMapPasteInput() {
        const local = extractCoordsLocal(this.mapPaste);
        if (local) {
            this.placeMarker(local[0], local[1], true);
            this.setStatus('Koordinat diterapkan ke peta. Geser pin jika perlu penyesuaian.');
        }
    },

    async applyMapsInput() {
        const raw = String(this.mapPaste || '').trim();
        if (!raw) {
            this.setStatus('Tempel koordinat (mis. -6.597147, 106.806039) atau tautan Bagikan Google Maps terlebih dahulu.', true);
            return;
        }

        const local = extractCoordsLocal(raw);
        if (local) {
            this.placeMarker(local[0], local[1], true);
            this.setStatus('Koordinat berhasil diterapkan ke peta.');
            return;
        }

        if (!lookupUrl) {
            this.setStatus('Format link atau koordinat tidak dikenali.', true);
            return;
        }

        this.parsingLink = true;
        this.setStatus('Mengambil titik lokasi dari tautan Google Maps...');
        try {
            const data = await this.postLookup({ mode: 'maps', query: raw });
            if (data.ok && data.lat !== undefined && data.lng !== undefined) {
                this.placeMarker(data.lat, data.lng, true);
                this.setStatus('Titik lokasi dari Google Maps berhasil ditemukan. Geser pin bila perlu.');
            } else {
                this.setStatus(data.message || 'Gagal membaca koordinat dari link tersebut.', true);
            }
        } catch {
            this.setStatus('Gagal memproses link Google Maps. Coba salin angka koordinatnya langsung.', true);
        } finally {
            this.parsingLink = false;
        }
    },

    detectGps() {
        if (!navigator.geolocation) {
            this.setStatus('Browser Anda tidak mendukung GPS otomatis. Silakan klik atau geser pin di peta.', true);
            return;
        }
        this.loadingGps = true;
        this.setStatus('');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                this.placeMarker(pos.coords.latitude, pos.coords.longitude, true);
                this.loadingGps = false;
                this.setStatus('Lokasi perangkat ditemukan. Geser pin bila perlu tepat di pintu toko.');
            },
            () => {
                this.loadingGps = false;
                this.setStatus('Izin lokasi ditolak atau gagal. Klik langsung titik usaha pada peta atau tempel koordinat.', true);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    },

    async findAddressOnMap() {
        const addressInput = document.getElementById('address');
        const regionSelect = document.querySelector('select[name="region_id"]');
        const q = (addressInput?.value || '').trim();
        if (q.length < 4) {
            this.setStatus('Isi alamat lengkap usaha terlebih dahulu sebelum mencari di peta.', true);
            addressInput?.focus();
            return;
        }
        if (!lookupUrl) return;

        this.searchingAddress = true;
        this.setStatus('Mencari lokasi alamat pada peta...');
        try {
            const regionId = regionSelect?.value ? Number(regionSelect.value) : null;
            const data = await this.postLookup({ mode: 'address', query: q, region_id: regionId });
            if (data.ok && data.lat !== undefined && data.lng !== undefined) {
                this.placeMarker(data.lat, data.lng, true);
                this.setStatus(`Area ditemukan${data.display ? ': ' + data.display : ''}. Geser pin ke lokasi bangunan yang tepat.`);
            } else {
                this.setStatus(data.message || 'Alamat belum ketemu otomatis. Klik langsung dan geser pin di peta Bogor.', true);
            }
        } catch {
            this.setStatus('Gagal mencari alamat otomatis. Silakan geser atau klik langsung titik pada peta.', true);
        } finally {
            this.searchingAddress = false;
        }
    },

    async postLookup(payload) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(lookupUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify(payload),
        });
        return await res.json();
    },
});
