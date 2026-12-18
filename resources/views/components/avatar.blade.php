@props(['user' => null, 'src' => null, 'name' => null, 'size' => 'size-10'])
@php
    $label = $name ?? $user?->displayName() ?? '';
    $url = $src ?? ($user?->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) : null);
    $initials = collect(explode(' ', trim($label)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
@if($url)
    <img src="{{ $url }}" alt="{{ $label }}" loading="lazy" decoding="async" {{ $attributes->class([$size, 'shrink-0 rounded-full object-cover']) }}>
@else
    <span role="img" aria-label="{{ $label }}" {{ $attributes->class([$size, 'inline-flex shrink-0 items-center justify-center rounded-full bg-mint-100 text-sm font-extrabold text-forest-700']) }}>{{ $initials ?: '?' }}</span>
@endif
