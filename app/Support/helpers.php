<?php

use App\Support\Money;

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $value): string { return Money::format($value); }
}

if (! function_exists('rupiah_short')) {
    function rupiah_short(int $value): string { return Money::short($value); }
}

if (! function_exists('asset_image')) {
    /**
     * Semua gambar lewat config/images.php. Urutan: file yang dipetakan (mis. hero.jpg, foto asli)
     * -> versi .svg dengan nama sama (ilustrasi sementara) -> fallback.
     */
    function asset_image(string $key): string
    {
        $path = config("images.$key", config('images.fallback'));
        $candidates = [$path, preg_replace('/\.(jpg|jpeg|png|webp)$/i', '.svg', $path), config('images.fallback')];

        foreach ($candidates as $candidate) {
            if (is_file(public_path($candidate))) {
                return asset($candidate).'?v='.filemtime(public_path($candidate));
            }
        }

        return asset(config('images.fallback'));
    }
}

if (! function_exists('icon_svg')) {
    /** Inline SVG Lucide (dari paket lucide-static). Dekoratif: aria-hidden. */
    function icon_svg(string $name, string $class = 'size-5'): string
    {
        static $cache = [];
        $name = preg_replace('/[^a-z0-9\-]/', '', $name);

        if (! isset($cache[$name])) {
            $file = base_path("node_modules/lucide-static/icons/{$name}.svg");
            $cache[$name] = is_file($file) ? (string) file_get_contents($file) : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg>';
        }

        if (! preg_match('/\b(size-|w-|h-)/', $class)) {
            $class = trim('size-5 '.$class);
        }

        $svg = preg_replace('/<!--.*?-->/s', '', $cache[$name]);
        $svg = preg_replace_callback('/<svg\b[^>]*>/', function ($m) use ($class) {
            $tag = preg_replace(['/\s(width|height)="[^"]*"/', '/\sclass="[^"]*"/'], '', $m[0]);

            return substr($tag, 0, -1).' class="'.e($class).' shrink-0" aria-hidden="true" focusable="false">';
        }, trim($svg), 1);

        return $svg;
    }
}

if (! function_exists('status_tone')) {
    /** Nilai status (enum->value) -> nada status-pill. */
    function status_tone(string $value): string
    {
        return match ($value) {
            'completed', 'paid', 'accepted', 'verified', 'transferred', 'active' => 'success',
            'awaiting_payment', 'pending', 'submitted', 'shortlisted', 'queued', 'draft', 'revision_requested' => 'warning',
            'rejected', 'cancelled', 'failed', 'expired', 'suspended' => 'danger',
            'published', 'in_progress', 'processing' => 'info',
            default => 'neutral',
        };
    }
}

if (! function_exists('whatsapp_url')) {
    /** Konversi nomor telepon/WA Indonesia ke tautan https://wa.me/62... */
    function whatsapp_url(?string $phone, ?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 8) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '');
    }
}

if (! function_exists('normalize_phone_key')) {
    /** Bentuk kanonik nomor HP Indonesia (08...) untuk pengecekan duplikasi lintas akun. */
    function normalize_phone_key(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 8) {
            return null;
        }
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }
        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }
}
