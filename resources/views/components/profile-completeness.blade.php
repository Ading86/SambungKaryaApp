@props(['check'])
<div {{ $attributes->class(['card p-5']) }}>
    <div class="flex items-center justify-between"><h2 class="text-lg">Kelengkapan profil</h2><span class="text-2xl font-extrabold">{{ $check['percent'] }}%</span></div>
    <div class="mt-3 h-3 overflow-hidden rounded-full bg-mint-100" role="progressbar" aria-valuenow="{{ $check['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil"><div class="h-full rounded-full bg-accent-500 transition-all duration-500" style="width: {{ $check['percent'] }}%"></div></div>
    @if($check['missing'])
        <ul class="mt-4 space-y-1 text-sm">@foreach($check['missing'] as $m)<li class="flex items-center gap-2 text-ink-600"><x-icon name="circle-dot" class="size-4 text-accent-700"/>{{ ucfirst($m['label']) }}</li>@endforeach</ul>
    @else<p class="mt-4 flex items-center gap-2 text-sm font-semibold text-forest-700"><x-icon name="circle-check" class="size-4"/>Profil sudah memenuhi syarat melamar.</p>@endif
</div>
