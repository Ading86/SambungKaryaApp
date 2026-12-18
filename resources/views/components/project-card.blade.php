@props(['project', 'href' => null])
@php
    $loc = $project->work_mode->value === 'remote' ? 'Jarak jauh' : 'Pengerjaan di '.($project->region?->name ?? $project->umkmProfile?->region?->name ?? 'Bogor');
@endphp
<article class="card card-hover flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <span class="rounded-md bg-mint-50 px-2.5 py-1 text-forest-700">{{ $project->category->name }}</span>
            <span class="text-ink-600">{{ $project->umkmProfile?->business_name }}</span>
        </div>
        <h3 class="mt-2 truncate text-lg font-extrabold text-forest-900">
            <a href="{{ $href ?? '#' }}" class="hover:text-forest-700 hover:underline">{{ $project->title }}</a>
        </h3>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-ink-600">
            <span class="inline-flex items-center gap-1.5"><x-icon name="map-pin" class="size-4 text-forest-700"/>{{ $loc }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="size-4 text-forest-700"/>{{ $project->remaining_slots }} dari {{ $project->talent_needed }} posisi</span>
            @if($project->apply_until)
                <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-forest-700"/>Tutup {{ $project->apply_until->translatedFormat('j M Y') }}</span>
            @endif
        </div>
    </div>
    <div class="flex items-center justify-between gap-4 border-t border-line pt-3 sm:flex-col sm:items-end sm:border-t-0 sm:border-l sm:pl-5 sm:pt-0">
        <div class="sm:text-right">
            <p class="text-xs font-semibold text-ink-600">Anggaran per talenta</p>
            <p class="text-xl font-extrabold text-forest-900 tabular-nums">{{ rupiah($project->budget_per_talent) }}</p>
        </div>
        <a href="{{ $href ?? '#' }}" class="btn btn-outline btn-sm">Lihat detail</a>
    </div>
</article>
