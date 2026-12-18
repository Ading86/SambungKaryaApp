@props([
    'route',
    'params' => [],
    'label' => 'Ekspor',
])
@php
    $base = is_array($params) ? $params : [];
    unset($base['format']);
    $formats = [
        'csv' => ['Ekspor CSV', 'file-text', 'Format tabel standar (.csv)'],
        'xlsx' => ['Ekspor Excel', 'file-spreadsheet', 'Workbook Microsoft Excel (.xlsx)'],
        'pdf' => ['Ekspor PDF', 'file', 'Dokumen siap cetak (.pdf)'],
    ];
@endphp
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative inline-block">
    <button type="button"
            @click="open = !open"
            aria-haspopup="menu"
            :aria-expanded="open.toString()"
            class="btn btn-outline btn-sm !bg-white">
        <x-icon name="download" class="size-4"/>
        <span>{{ $label }}</span>
        <x-icon name="chevron-down" class="size-4 transition-transform duration-150" ::class="open && 'rotate-180'"/>
    </button>

    <div x-show="open"
         x-cloak
         x-transition.origin.top.right
         role="menu"
         class="absolute left-0 z-40 mt-2 w-60 overflow-hidden rounded-2xl border border-line bg-white p-1.5 shadow-lg sm:left-auto sm:right-0">
        @foreach($formats as $fmt => [$title, $icon, $desc])
            <a href="{{ route($route, array_merge($base, ['format' => $fmt])) }}"
               role="menuitem"
               @click="open = false"
               class="flex items-start gap-2.5 rounded-xl px-3 py-2.5 text-left transition hover:bg-mint-50">
                <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-cream-100 text-forest-700">
                    <x-icon :name="$icon" class="size-4"/>
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-extrabold text-forest-900">{{ $title }}</span>
                    <span class="block text-[11px] text-ink-600">{{ $desc }}</span>
                </span>
            </a>
        @endforeach
    </div>
</div>
