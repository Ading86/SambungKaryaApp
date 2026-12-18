@props(['tone' => 'neutral', 'label' => null])
@php
    $map = [
        'success' => ['bg-mint-100 text-forest-700', 'circle-check'],
        'warning' => ['bg-cream-100 text-accent-700', 'clock'],
        'danger'  => ['bg-danger-soft text-danger', 'circle-x'],
        'info'    => ['bg-info-soft text-info', 'info'],
        'neutral' => ['bg-mint-50 text-ink-600', 'circle-dot'],
    ];
    [$cls, $ico] = $map[$tone] ?? $map['neutral'];
@endphp
<span {{ $attributes->class(["inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold $cls"]) }}>
    <x-icon :name="$ico" class="size-3.5"/>{{ $label ?? $slot }}
</span>
