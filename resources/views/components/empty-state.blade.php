@props(['icon' => 'leaf', 'title', 'text' => null])
<div {{ $attributes->class(['relative overflow-hidden rounded-card border border-dashed border-line bg-white px-6 py-12 text-center']) }}>
    <span class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-mint-100 text-forest-700"><x-icon :name="$icon" class="size-7"/></span>
    <h3 class="mt-4 text-lg">{{ $title }}</h3>
    @if($text)<p class="mx-auto mt-1 max-w-md text-ink-600">{{ $text }}</p>@endif
    @if(trim($slot))<div class="mt-5 flex justify-center">{{ $slot }}</div>@endif
</div>
