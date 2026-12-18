@props(['active'])

@php
$classes = ($active ?? false)
    ? 'site-nav-link site-nav-link-active'
    : 'site-nav-link site-nav-link-idle';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
