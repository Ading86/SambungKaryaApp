@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'icon' => null, 'arrow' => false, 'size' => null])
@php
    $variantClass = match ($variant) {
        'outline' => 'btn-outline',
        'accent' => 'btn-accent',
        'white' => 'btn-white',
        'danger' => 'btn-danger',
        default => 'btn-primary',
    };
    $classes = 'btn '.$variantClass.($size === 'sm' ? ' btn-sm' : '');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>
        @if($icon)<x-icon :name="$icon" class="size-4"/>@endif
        {{ $slot }}
        @if($arrow)<x-icon name="arrow-right" class="btn-arrow size-4"/>@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes]) }}>
        @if($icon)<x-icon :name="$icon" class="size-4"/>@endif
        {{ $slot }}
        @if($arrow)<x-icon name="arrow-right" class="btn-arrow size-4"/>@endif
    </button>
@endif
