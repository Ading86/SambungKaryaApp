@props(['talent', 'href' => '#'])
<a href="{{ $href }}" class="card card-hover flex items-start gap-3.5 p-4 text-left">
    <x-avatar :user="$talent->user" :name="$talent->display_name" size="size-12" class="text-base"/>
    <div class="min-w-0 flex-1">
        <h3 class="truncate text-base font-extrabold text-forest-900">{{ $talent->display_name }}</h3>
        <p class="mt-0.5 truncate text-xs font-medium text-ink-600">{{ $talent->category?->name }} · {{ $talent->region?->name }}</p>
        <p class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-accent-700">
            <x-icon name="star" class="size-3.5"/>{{ $talent->avg_rating ? number_format($talent->avg_rating, 1, ',', '.') : 'Profil baru' }}
        </p>
    </div>
</a>
