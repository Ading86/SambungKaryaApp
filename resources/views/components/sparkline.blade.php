@props(['data' => [], 'tone' => 'forest'])
@php
    $w = 160; $h = 56; $n = count($data);
    $max = max(1, ...($data ?: [1])); $min = min($data ?: [0]);
    $range = max($max - $min, 1);
    $pts = [];
    foreach ($data as $i => $v) {
        $pts[] = [round($i * ($w / max($n - 1, 1)), 1), round($h - 8 - (($v - $min) / $range) * ($h - 16), 1)];
    }
    $line = '';
    if ($n === 1) {
        $line = 'M'.$pts[0][0].','.$pts[0][1];
    } elseif ($n > 1) {
        $line = 'M'.$pts[0][0].','.$pts[0][1];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $pts[$i === 0 ? $i : $i - 1];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[$i + 2 < $n ? $i + 2 : $i + 1];
            $cp1x = round($p1[0] + ($p2[0] - $p0[0]) / 6, 1);
            $cp1y = round($p1[1] + ($p2[1] - $p0[1]) / 6, 1);
            $cp2x = round($p2[0] - ($p3[0] - $p1[0]) / 6, 1);
            $cp2y = round($p2[1] - ($p3[1] - $p1[1]) / 6, 1);
            $line .= " C{$cp1x},{$cp1y} {$cp2x},{$cp2y} {$p2[0]},{$p2[1]}";
        }
    }
    $area = $n ? $line." L$w,$h L0,$h Z" : '';
    $uid = 'sp-'.substr(md5(json_encode($data).$tone.uniqid('', true)), 0, 8);
    $stroke = $tone === 'accent' ? 'stroke-accent-500' : ($tone === 'leaf' ? 'stroke-forest-500' : 'stroke-forest-700');
    $hex = $tone === 'accent' ? '#F58A2E' : ($tone === 'leaf' ? '#2E8560' : '#14573F');
@endphp
<svg viewBox="0 0 {{ $w }} {{ $h }}" {{ $attributes->class(['h-14 w-full']) }} preserveAspectRatio="none" role="img" aria-label="Tren 14 hari terakhir">
    @if($n)
        <defs>
            <linearGradient id="{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="{{ $hex }}" stop-opacity="0.24"/>
                <stop offset="100%" stop-color="{{ $hex }}" stop-opacity="0.01"/>
            </linearGradient>
        </defs>
        <path d="{{ $area }}" fill="url(#{{ $uid }})"/>
        <path d="{{ $line }}" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" class="{{ $stroke }}"/>
    @endif
</svg>
