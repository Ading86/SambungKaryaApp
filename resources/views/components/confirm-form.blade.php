@props(['action', 'method' => 'POST', 'label', 'title', 'text' => null, 'confirm' => 'Ya, lanjutkan', 'variant' => 'primary', 'trigger' => 'outline', 'icon' => null])
<div x-data="{ open: false }" class="inline-block">
    <button type="button" @click="open = true" {{ $attributes->class(['btn btn-sm btn-'.$trigger]) }}>
        @if($icon)<x-icon :name="$icon" class="size-4"/>@endif{{ $label }}
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="dlg-{{ md5($action.$label) }}">
            <div class="absolute inset-0 bg-forest-900/50" @click="open = false" x-transition.opacity></div>
            <div x-show="open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 x-trap.noscroll="open" @keydown.escape.window="open = false" class="card relative w-full max-w-md p-6 shadow-lift">
                <h2 id="dlg-{{ md5($action.$label) }}" class="text-xl">{{ $title }}</h2>
                @if($text)<p class="mt-2 text-ink-600">{{ $text }}</p>@endif
                {{ $slot }}
                <form method="POST" action="{{ $action }}" class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    @csrf @if(strtoupper($method) !== 'POST') @method($method) @endif
                    <button type="button" @click="open = false" class="btn btn-outline btn-sm">Batal</button>
                    <button type="submit" class="btn btn-{{ $variant }} btn-sm">{{ $confirm }}</button>
                </form>
            </div>
        </div>
    </template>
</div>
