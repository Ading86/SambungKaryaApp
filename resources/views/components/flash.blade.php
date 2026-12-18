@php
    $items = collect([['success', session('success'), 'circle-check', 'bg-mint-100 text-forest-700'], ['warning', session('warning'), 'triangle-alert', 'bg-cream-100 text-accent-700'], ['error', session('error'), 'circle-x', 'bg-danger-soft text-danger']])->filter(fn ($i) => $i[1]);
@endphp
@if($items->isNotEmpty())
    <div class="pointer-events-none fixed inset-x-4 top-4 z-[70] mx-auto flex max-w-md flex-col gap-2" role="status" aria-live="polite">
        @foreach($items as [$t, $msg, $ico, $cls])
            <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 5000)" x-show="open" x-transition.duration.250ms
                 class="pointer-events-auto flex items-start gap-3 rounded-2xl px-4 py-3 text-sm font-semibold shadow-lift {{ $cls }}">
                <x-icon :name="$ico" class="mt-0.5 size-5"/><p class="flex-1">{{ $msg }}</p>
                <button type="button" @click="open = false" class="-m-2 inline-flex size-11 items-center justify-center" aria-label="Tutup"><x-icon name="x" class="size-4"/></button>
            </div>
        @endforeach
    </div>
@endif
