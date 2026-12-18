@props(['icon' => null])
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-md border border-mint-100 bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700']) }}>
    @if($icon)<x-icon :name="$icon" class="size-3.5"/>@endif{{ $slot }}
</span>
