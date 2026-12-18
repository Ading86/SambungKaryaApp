@php $cols = $apps->count(); $canPick = $project->status === \App\Enums\ProjectStatus::Published && ! $project->is_full; @endphp
<x-layouts.umkm title="Bandingkan Pelamar">
    <a href="{{ route('umkm.projects.applicants', $project) }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>Kembali ke pelamar</a>
    <h1 class="mt-3 text-3xl sm:text-4xl">Bandingkan Pelamar</h1><p class="mt-1 text-ink-600">{{ $project->title }}</p>
    <div class="mt-6 overflow-x-auto pb-2">
        <div class="grid min-w-[640px] gap-4" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr))">
            @foreach($apps as $a)
                @php $t = $a->talentProfile; @endphp
                <article class="card flex flex-col p-5">
                    <div class="text-center"><x-avatar :user="$t->user" :name="$t->display_name" size="size-16" class="mx-auto text-lg"/>
                        <h2 class="mt-2 text-lg">{{ $t->display_name }}</h2><p class="text-sm text-ink-600">{{ $t->tagline }}</p></div>
                    <dl class="mt-4 flex-1 divide-y divide-line text-sm">
                        @foreach([['Kategori', $t->category?->name], ['Asal', $t->region?->name], ['Pengalaman', ($t->experience_years ?? 0).' tahun'], ['Rating', $t->avg_rating ? number_format($t->avg_rating, 1, ',', '.').' ('.$t->reviews_count.' ulasan)' : 'Belum ada'], ['Ketersediaan', $t->availability === 'open' ? 'Tersedia' : 'Sedang sibuk'], ['Keahlian', implode(', ', $t->skills ?? [])]] as [$l, $v])
                            <div class="py-2.5"><dt class="text-xs text-ink-600">{{ $l }}</dt><dd class="font-bold">{{ $v ?: '-' }}</dd></div>
                        @endforeach
                        <div class="py-2.5"><dt class="text-xs text-ink-600">Pesan perkenalan</dt><dd class="mt-1 text-forest-900">{{ \Illuminate\Support\Str::limit($a->message, 220) }}</dd></div>
                        <div class="py-2.5"><dt class="text-xs text-ink-600">Karya yang dilampirkan</dt>
                            <dd class="mt-1 grid grid-cols-2 gap-2">@foreach($a->portfolioItems->take(4) as $item)<img src="{{ $item->media->first()?->url ?? asset_image('fallback') }}" alt="{{ $item->title }}" loading="lazy" decoding="async" class="aspect-square rounded-lg bg-mint-100 object-cover">@endforeach</dd></div>
                    </dl>
                    <div class="mt-4 space-y-2">
                        @if(in_array($a->status->value, ['submitted', 'shortlisted'], true) && $canPick)
                            <x-confirm-form :action="route('umkm.applications.accept', $a)" label="Pilih talenta ini" trigger="primary" class="w-full" title="Pilih {{ $t->display_name }}?" confirm="Ya, pilih"
                                :text="'Anda akan diminta membayar '.rupiah($project->budget_per_talent).' tanpa biaya tambahan.'"/>
                        @else<x-status-pill :tone="status_tone($a->status->value)" :label="$a->status->label()"/>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-layouts.umkm>
