@props(['label', 'value', 'icon' => 'users', 'tone' => 'forest', 'spark' => [], 'growth' => null])
@php
    $bubble = match ($tone) {
        'accent' => 'bg-cream-100 text-accent-700',
        'leaf' => 'bg-mint-100 text-forest-600',
        default => 'bg-mint-100 text-forest-700',
    };
@endphp
<div {{ $attributes->class(['p-4 sm:p-5']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-bold text-ink-600">{{ $label }}</span>
        <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $bubble }}"><x-icon :name="$icon" class="size-4"/></span>
    </div>
    <div class="mt-2.5 flex items-end justify-between gap-3">
        <div>
            <p class="text-2xl font-extrabold leading-none tracking-tight text-forest-900 tabular-nums sm:text-[1.75rem]">{{ number_format((int) $value, 0, ',', '.') }}</p>
            @if($growth !== null)
                <p class="mt-1.5 inline-flex items-center gap-0.5 text-xs font-bold {{ $growth >= 0 ? 'text-forest-700' : 'text-danger' }}">
                    <x-icon :name="$growth >= 0 ? 'chevron-up' : 'chevron-down'" class="size-3.5"/>{{ number_format(abs($growth), 1, ',', '.') }}% vs periode lalu
                </p>
            @endif
        </div>
        @if(count($spark))
            <div class="w-20 shrink-0 sm:w-24"><x-sparkline :data="$spark" :tone="$tone"/></div>
        @endif
    </div>
</div>
