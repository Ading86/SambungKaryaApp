@php
    $tabs = ['semua' => ['Semua', $counts->except('withdrawn')->sum()], 'baru' => ['Baru', $counts['submitted'] ?? 0], 'dipertimbangkan' => ['Dipertimbangkan', $counts['shortlisted'] ?? 0], 'diterima' => ['Diterima', $counts['accepted'] ?? 0], 'ditolak' => ['Ditolak', $counts['rejected'] ?? 0]];
    $canPick = $project->status === \App\Enums\ProjectStatus::Published && ! $project->is_full;
@endphp
<x-layouts.umkm :title="'Pelamar · '.$project->title">
    <a href="{{ route('umkm.projects.show', $project) }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>{{ $project->title }}</a>
    <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl sm:text-4xl">Pelamar</h1>
            <p class="mt-1 text-ink-600">{{ $project->accepted_count }} dari {{ $project->talent_needed }} talenta sudah dipilih · {{ rupiah($project->budget_per_talent) }} per talenta</p></div>
        @if($project->is_full)<x-status-pill tone="success" label="Semua posisi terisi"/>@endif
    </div>

    <nav class="mt-6 flex gap-2 overflow-x-auto pb-1" aria-label="Filter pelamar">
        @foreach($tabs as $k => [$t, $n])
            <a href="{{ route('umkm.projects.applicants', [$project, 'tab' => $k]) }}" @class(['inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full px-4 text-sm font-bold', 'bg-forest-700 text-white' => $tab === $k, 'bg-white hover:bg-mint-100' => $tab !== $k])>{{ $t }}<span class="rounded-full bg-black/10 px-2 text-xs">{{ $n }}</span></a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('umkm.projects.compare', $project) }}" x-data="{ picked: [] }" class="mt-5">
        <div class="space-y-4">
            @forelse($apps as $a)
                @php $t = $a->talentProfile; $thumb = $a->portfolioItems->take(3); @endphp
                <article class="card p-5">
                    <div class="flex flex-wrap items-start gap-4">
                        <x-avatar :user="$t->user" :name="$t->display_name" size="size-14" class="text-lg"/>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2"><h2 class="text-lg">{{ $t->display_name }}</h2>
                                <x-status-pill :tone="status_tone($a->status->value)" :label="$a->status->label()"/></div>
                            <p class="text-sm text-ink-600">{{ $t->category?->name }} · {{ $t->region?->name }} · {{ $t->experience_years ?? 0 }} tahun pengalaman</p>
                            <p class="mt-1 inline-flex items-center gap-1 text-sm font-bold text-accent-700"><x-icon name="star" class="size-4"/>{{ $t->avg_rating ? number_format($t->avg_rating, 1, ',', '.') : 'Belum ada rating' }}@if($t->reviews_count) <span class="font-medium text-ink-600">({{ $t->reviews_count }} ulasan)</span>@endif</p>
                        </div>
                        <label class="inline-flex min-h-[44px] items-center gap-2 text-sm font-semibold"><input type="checkbox" name="ids[]" value="{{ $a->id }}" x-model="picked" :disabled="picked.length >= 3 && !picked.includes('{{ $a->id }}')" class="size-5 rounded border-line text-forest-700 focus:ring-forest-700">Bandingkan</label>
                    </div>
                    <p class="mt-4 rounded-2xl bg-cream-50 p-4 text-sm text-forest-900">{{ $a->message }}</p>
                    @if($thumb->isNotEmpty())
                        <ul class="mt-4 grid grid-cols-3 gap-3" aria-label="Karya yang dilampirkan">
                            @foreach($thumb as $item)<li><img src="{{ $item->media->first()?->url ?? asset_image('fallback') }}" alt="{{ $item->title }}" loading="lazy" decoding="async" class="aspect-[4/3] w-full rounded-xl bg-mint-100 object-cover"><p class="mt-1 truncate text-xs text-ink-600">{{ $item->title }}</p></li>@endforeach
                        </ul>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-button :href="Route::has('talent.public') ? route('talent.public', $t->username) : '#'" variant="outline" size="sm" icon="user-round">Lihat profil</x-button>
                        @if($a->status->value === 'submitted')
                            <x-confirm-form :action="route('umkm.applications.shortlist', $a)" label="Pertimbangkan" icon="bookmark" title="Masukkan ke daftar pertimbangan?" confirm="Ya, pertimbangkan"/>
                        @endif
                        @if(in_array($a->status->value, ['submitted', 'shortlisted'], true))
                            <x-confirm-form :action="route('umkm.applications.reject', $a)" label="Tolak" icon="x" variant="danger" title="Tolak pelamar ini?" :text="$t->display_name.' akan diberi tahu bahwa lamarannya belum terpilih.'" confirm="Ya, tolak"/>
                            @if($canPick)
                                <x-confirm-form :action="route('umkm.applications.accept', $a)" label="Pilih talenta ini" icon="circle-check" trigger="primary" title="Pilih {{ $t->display_name }}?" confirm="Ya, pilih talenta ini"
                                    :text="'Anda akan diminta membayar '.rupiah($project->budget_per_talent).' (tanpa biaya tambahan) dalam '.\App\Models\Setting::int('payment_due_hours', 48).' jam. Dana ditahan aman sampai Anda menerima hasil kerja.'"/>
                            @endif
                        @endif
                        @if($a->collaboration)<x-status-pill :tone="status_tone($a->collaboration->status->value)" :label="$a->collaboration->status->label()" class="self-center"/>@endif
                    </div>
                </article>
            @empty
                <x-empty-state icon="users" title="Belum ada pelamar di sini" text="Bagikan proyek Anda atau tunggu beberapa saat. Kreator akan segera melamar."/>
            @endforelse
        </div>
        <div x-show="picked.length >= 2" x-cloak x-transition class="fixed inset-x-4 bottom-4 z-30 mx-auto flex max-w-md items-center justify-between gap-3 rounded-full bg-forest-700 p-2 pl-5 text-white shadow-lift lg:left-[272px]">
            <span class="text-sm font-bold" x-text="picked.length + ' pelamar dipilih'"></span>
            <button type="submit" class="btn btn-accent btn-sm">Bandingkan<x-icon name="arrow-right" class="btn-arrow size-4"/></button>
        </div>
    </form>
</x-layouts.umkm>
