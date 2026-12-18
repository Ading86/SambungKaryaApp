<?php

namespace App\Services;

use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Menyelesaikan koordinat dari input teks/link Google Maps (termasuk short link maps.app.goo.gl)
 * serta geocoding alamat usaha Indonesia (Nominatim + fallback Photon).
 */
class LocationLookupService
{
    private const ALLOWED_GMAPS_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
        'maps.google.com',
        'www.google.com',
        'google.com',
        'www.google.co.id',
        'google.co.id',
    ];

    /** @return array{lat: float, lng: float, display: ?string}|null */
    public function parseMapsInput(string $raw): ?array
    {
        $text = trim($raw);
        if ($text === '') {
            return null;
        }

        if ($coords = $this->extractCoordinatesFromText($text)) {
            return $coords + ['display' => null];
        }

        if (filter_var($text, FILTER_VALIDATE_URL) && $this->isAllowedGoogleMapsUrl($text)) {
            $resolved = $this->resolveGoogleMapsShortUrl($text);
            if ($resolved && ($coords = $this->extractCoordinatesFromText($resolved))) {
                return $coords + ['display' => null];
            }
        }

        return null;
    }

    /** @return array{lat: float, lng: float, display: ?string}|null */
    public function geocodeAddress(string $address, ?string $regionName = null): ?array
    {
        $queries = $this->buildAddressQueries($address, $regionName);

        foreach ($queries as $q) {
            if ($hit = $this->queryNominatim($q)) {
                return $hit;
            }
        }

        foreach ($queries as $q) {
            if ($hit = $this->queryPhoton($q)) {
                return $hit;
            }
        }

        return null;
    }

    /** @return array{lat: float, lng: float}|null */
    public function extractCoordinatesFromText(string $raw): ?array
    {
        $v = urldecode(str_replace('&amp;', '&', $raw));

        // 1. Format DMS: 6°35'49.7"S 106°48'21.7"E
        if (preg_match('/(\d{1,2})\s*[°º]\s*(\d{1,2})\s*[\'’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["”″]?\s*([NS])[\s,;]+(\d{1,3})\s*[°º]\s*(\d{1,2})\s*[\'’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["”″]?\s*([EW])/iu', $v, $m)) {
            $lat = ((float) $m[1] + ((float) $m[2] / 60) + ((float) str_replace(',', '.', $m[3]) / 3600)) * (strtoupper($m[4]) === 'S' ? -1 : 1);
            $lng = ((float) $m[5] + ((float) $m[6] / 60) + ((float) str_replace(',', '.', $m[7]) / 3600)) * (strtoupper($m[8]) === 'W' ? -1 : 1);
            if ($this->validLatLng($lat, $lng)) {
                return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
            }
        }

        // 2. Pola URL & teks koordinat desimal Google Maps / umum
        $patterns = [
            '/!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            '/@(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)/',
            '/[?&](?:q|ll|center|destination|query)=\+?(-?\d{1,3}\.\d+)(?:,|%2C|\s)\+?(-?\d{1,3}\.\d+)/i',
            '/\/maps\/(?:search|place|dir)\/(?:[^\/]*\/)?\+?(-?\d{1,3}\.\d+),\+?(-?\d{1,3}\.\d+)/i',
            '/(?<![\d.\-])(-?\d{1,2}\.\d{3,})[\s,;]+(?:\+)?(-?\d{1,3}\.\d{3,})(?![\d.])/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $v, $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];
                if ($this->validLatLng($lat, $lng)) {
                    return ['lat' => round($lat, 7), 'lng' => round($lng, 7)];
                }
            }
        }

        return null;
    }

    private function validLatLng(float $lat, float $lng): bool
    {
        return abs($lat) <= 90 && abs($lng) <= 180 && ! ($lat === 0.0 && $lng === 0.0);
    }

    private function isAllowedGoogleMapsUrl(string $url): bool
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && in_array($host, self::ALLOWED_GMAPS_HOSTS, true);
    }

    private function resolveGoogleMapsShortUrl(string $url): ?string
    {
        $current = $url;

        try {
            for ($hop = 0; $hop < 5; $hop++) {
                if (! $this->isAllowedGoogleMapsUrl($current)) {
                    break;
                }

                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; SambungKarya/1.0)',
                    'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
                ])->withOptions(['allow_redirects' => false])->timeout(6)->get($current);

                $location = $response->header('Location');
                if ($location) {
                    if ($this->extractCoordinatesFromText($location)) {
                        return $location;
                    }
                    $current = str_starts_with($location, 'http') ? $location : $current;
                    continue;
                }

                $body = $response->body();
                if ($body !== '' && $this->extractCoordinatesFromText($body)) {
                    return $body;
                }

                break;
            }
        } catch (\Throwable) {
            return null;
        }

        return $current;
    }

    /** @return array<int, string> */
    private function buildAddressQueries(string $address, ?string $regionName): array
    {
        $clean = trim($address);
        // Bersihkan frasa patokan/nomor lokal agar geocoder fokus pada jalan, kelurahan, dan kecamatan
        $stripped = preg_replace('/\([^)]*\)/u', ' ', $clean);
        $stripped = preg_replace('/\b(?:rt|rw)\.?\s*\d+(?:\s*\/\s*(?:rw\.?\s*)?\d+)?/iu', ' ', (string) $stripped);
        $stripped = preg_replace('/\b(?:no|nomor|blok|kav|lantai|lt)\.?\s*[a-z0-9\-\/]+/iu', ' ', (string) $stripped);
        $stripped = preg_replace('/\bjl\.?\b/iu', 'Jalan', (string) $stripped);
        $stripped = preg_replace('/\bjln\.?\b/iu', 'Jalan', (string) $stripped);
        $stripped = preg_replace('/\bkel\.?\b/iu', '', (string) $stripped);
        $stripped = preg_replace('/\bkec\.?\b/iu', '', (string) $stripped);
        $stripped = preg_replace('/\bkab\.?\b/iu', 'Kabupaten', (string) $stripped);
        $stripped = trim((string) preg_replace('/\s*,\s*,+/', ',', preg_replace('/\s+/', ' ', (string) $stripped)), " ,");

        $region = trim((string) $regionName);
        $hasRegion = $region !== '' && stripos($stripped, str_ireplace('Kabupaten ', '', $region)) !== false;
        $suffix = $region !== '' ? ($hasRegion ? '' : ', '.$region) : (stripos($stripped, 'bogor') === false ? ', Bogor' : '');

        $queries = [];
        if ($stripped !== '') {
            $queries[] = $stripped.$suffix;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $stripped))));
        if (count($parts) >= 2) {
            $queries[] = implode(', ', array_slice($parts, 0, 2)).($region !== '' ? ', '.$region : ', Bogor');
            $queries[] = implode(', ', array_slice($parts, -2)).($region !== '' ? ', '.$region : ', Bogor');
        }
        if (count($parts) >= 1) {
            $queries[] = end($parts).($region !== '' ? ', '.$region : ', Bogor');
        }

        return array_values(array_unique(array_filter($queries)));
    }

    /** @return array{lat: float, lng: float, display: ?string}|null */
    private function queryNominatim(string $q): ?array
    {
        try {
            $res = Http::withHeaders([
                'User-Agent' => 'SambungKarya/1.0 (+https://sambungkarya.id)',
                'Accept-Language' => 'id',
            ])->timeout(6)->get('https://nominatim.openstreetmap.org/search', [
                'format' => 'json',
                'limit' => 1,
                'countrycodes' => 'id',
                'viewbox' => '106.45,-6.30,107.15,-6.85',
                'q' => $q,
            ]);

            if (! $res->ok()) {
                return null;
            }
            $first = $res->json()[0] ?? null;
            if (! $first || ! isset($first['lat'], $first['lon'])) {
                return null;
            }

            return [
                'lat' => round((float) $first['lat'], 7),
                'lng' => round((float) $first['lon'], 7),
                'display' => (string) ($first['display_name'] ?? $q),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{lat: float, lng: float, display: ?string}|null */
    private function queryPhoton(string $q): ?array
    {
        try {
            $res = Http::withHeaders([
                'User-Agent' => 'SambungKarya/1.0 (+https://sambungkarya.id)',
            ])->timeout(6)->get('https://photon.komoot.io/api/', [
                'q' => $q,
                'limit' => 3,
                'lat' => -6.597147,
                'lon' => 106.806039,
            ]);

            if (! $res->ok()) {
                return null;
            }

            foreach (($res->json('features') ?? []) as $feat) {
                $props = $feat['properties'] ?? [];
                $country = strtoupper((string) ($props['countrycode'] ?? 'ID'));
                $coords = $feat['geometry']['coordinates'] ?? null;
                if ($country === 'ID' && is_array($coords) && count($coords) >= 2) {
                    $label = collect([$props['name'] ?? null, $props['street'] ?? null, $props['district'] ?? null, $props['city'] ?? null])->filter()->implode(', ');

                    return [
                        'lat' => round((float) $coords[1], 7),
                        'lng' => round((float) $coords[0], 7),
                        'display' => $label ?: $q,
                    ];
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Endpoint helper terpadu untuk UMKM maupun Super Admin. */
    public function handleRequest(Request $request): JsonResponse
    {
        $d = $request->validate([
            'mode' => ['required', 'in:maps,address'],
            'query' => ['required', 'string', 'max:500'],
            'region_id' => ['nullable', 'string', 'exists:regions,id'],
        ]);

        if ($d['mode'] === 'maps') {
            $res = $this->parseMapsInput($d['query']);
            if (! $res) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Koordinat tidak ditemukan dari link/teks tersebut. Pastikan menyalin koordinat (contoh: -6.597147, 106.806039) atau tautan Bagikan Google Maps.',
                ], 422);
            }

            return response()->json(['ok' => true] + $res);
        }

        $regionName = ! empty($d['region_id']) ? Region::whereKey($d['region_id'])->value('name') : null;
        $res = $this->geocodeAddress($d['query'], $regionName);
        if (! $res) {
            return response()->json([
                'ok' => false,
                'message' => 'Alamat tidak ditemukan otomatis. Coba tulis nama jalan/kecamatan saja lalu klik "Cari Alamat di Peta", atau geser pin langsung di peta.',
            ], 422);
        }

        return response()->json(['ok' => true] + $res);
    }
}
