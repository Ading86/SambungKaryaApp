@props(['light' => false, 'tagline' => true])
@if (! $light)
    <span {{ $attributes->class(['inline-flex flex-col items-start']) }}>
        <img src="{{ asset_image('brand-logo') }}" alt="SambungKarya" width="240" height="60" decoding="async" class="h-9 w-auto">
        @if($tagline)
            <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-600">Connect · Create · Grow</span>
        @endif
    </span>
@else
<span {{ $attributes->class(['inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 48 48" class="size-10 shrink-0" aria-hidden="true" fill="none" stroke-linecap="round" stroke-width="6">
        <path d="M14 30c-5-5-3-14 5-16 7-2 12 4 8 10-3 5-9 4-9 8 0 4 6 6 12 3" class="{{ $light ? 'stroke-white' : 'stroke-forest-700' }}"/>
        <path d="M34 18c5 5 3 14-5 16" class="stroke-accent-500"/>
    </svg>
    <span class="leading-none">
        <span class="block text-xl font-extrabold {{ $light ? 'text-white' : 'text-forest-900' }}">SambungKarya</span>
        @if($tagline)
            <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.18em] {{ $light ? 'text-mint-100' : 'text-ink-600' }}">Connect · Create · Grow</span>
        @endif
    </span>
</span>
@endif
