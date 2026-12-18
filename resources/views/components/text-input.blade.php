@props(['disabled' => false])

@php $passwordField = $attributes->get('type') === 'password'; @endphp
@if($passwordField)
    <div x-data="{ visible: false }" class="relative">
        <input @disabled($disabled) x-bind:type="visible ? 'text' : 'password'" {{ $attributes->class(['field', 'pr-24', 'disabled:bg-cream-50 disabled:text-ink-400']) }}>
        <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible"
                class="absolute right-1 top-1/2 inline-flex min-h-11 -translate-y-1/2 items-center rounded-control px-2.5 text-xs font-bold text-forest-700 transition-colors hover:bg-mint-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent-500"
                x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></button>
    </div>
@else
    <input @disabled($disabled) {{ $attributes->class(['field', 'disabled:bg-cream-50 disabled:text-ink-400']) }}>
@endif
