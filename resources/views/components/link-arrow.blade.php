@props(['href' => '#'])
<a href="{{ $href }}" {{ $attributes->class(['link-arrow']) }}>{{ $slot }}<x-icon name="arrow-right" class="btn-arrow size-4"/></a>
