@props(['items' => [], 'title' => ''])
@php
    $total = max(1, collect($items)->sum('value'));
    $r = 15.9155; $acc = 0;
    $strokes = ['stroke-forest-700', 'stroke-accent-500', 'stroke-forest-500', 'stroke-ink-400', 'stroke-accent-400'];
    $dots = ['bg-forest-700', 'bg-accent-500', 'bg-forest-500', 'bg-ink-400', 'bg-accent-400'];
    $top = collect($items)->sortByDesc('value')->first();
@endphp
<div {{ $attributes->class(['flex flex-col items-center gap-4 sm:flex-row']) }}>
    <div class="relative size-32 shrink-0">
        <svg viewBox="0 0 36 36" class="size-full -rotate-90" role="img" aria-label="{{ $title }}">
            <circle cx="18" cy="18" r="{{ $r }}" fill="none" class="stroke-mint-100" stroke-width="4.6"/>
            @foreach($items as $i => $it)
                @php $pct = $it['value'] / $total * 100; @endphp
                <circle cx="18" cy="18" r="{{ $r }}" fill="none" stroke-width="4.6" class="{{ $strokes[$i % 5] }}"
                        stroke-dasharray="{{ round(max($pct - 1.2, 0), 2) }} {{ round(100 - max($pct - 1.2, 0), 2) }}"
                        stroke-dashoffset="{{ round(-$acc, 2) }}"/>
                @php $acc += $pct; @endphp
            @endforeach
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="text-xl font-extrabold leading-none text-forest-900">{{ $items ? round(($top['value'] / $total) * 100) : 0 }}%</span>
            <span class="mt-1 max-w-[4.75rem] truncate text-[11px] font-semibold text-ink-600">{{ $top['name'] ?? '-' }}</span>
        </div>
    </div>
    <ul class="w-full min-w-0 space-y-2.5 text-sm">
        @forelse($items as $i => $it)
            <li class="flex items-center justify-between gap-2" title="{{ $it['name'] }}: {{ $it['value'] }}">
                <span class="flex min-w-0 items-center gap-2">
                    <span class="size-2.5 shrink-0 rounded-full {{ $dots[$i % 5] }}"></span>
                    <span class="text-[13px] font-semibold leading-snug text-forest-900">{{ $it['name'] }}</span>
                </span>
                <span class="shrink-0 text-[13px] font-extrabold text-forest-900 tabular-nums">{{ round($it['value'] / $total * 100) }}%</span>
            </li>
        @empty
            <li class="text-ink-600">Belum ada data.</li>
        @endforelse
    </ul>
</div>
