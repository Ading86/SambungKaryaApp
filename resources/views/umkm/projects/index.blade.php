<x-layouts.umkm title="Proyek Saya">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-3xl sm:text-4xl">Proyek Saya</h1><p class="mt-1 text-ink-600">Semua kebutuhan yang pernah Anda tulis.</p></div>
        <x-button :href="route('umkm.projects.create')" icon="plus">Buat Proyek</x-button>
    </div>
    <nav class="mt-6 flex gap-2 overflow-x-auto pb-1" aria-label="Filter status">
        @foreach([''=>'Semua','draft'=>'Draf','published'=>'Dibuka','in_progress'=>'Dikerjakan','completed'=>'Selesai','closed'=>'Ditutup'] as $k => $t)
            <a href="{{ route('umkm.projects.index', $k ? ['status' => $k] : []) }}" @class(['inline-flex min-h-[44px] shrink-0 items-center rounded-full px-4 text-sm font-bold', 'bg-forest-700 text-white' => ($status ?? '') === $k, 'bg-white text-forest-900 hover:bg-mint-100' => ($status ?? '') !== $k])>{{ $t }}</a>
        @endforeach
    </nav>
    <div class="mt-5 space-y-3">
        @forelse($projects as $p)
            <article class="card p-5 transition hover:border-forest-700/35">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><span class="rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $p->category->name }}</span>
                        <x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/>
                        @if($p->is_hidden)<x-status-pill tone="danger" label="Disembunyikan admin"/>@endif</div>
                        <h2 class="mt-2 text-lg"><a href="{{ route('umkm.projects.show', $p) }}" class="hover:underline">{{ $p->title }}</a></h2></div>
                    <p class="text-right"><span class="block text-xl font-extrabold">{{ rupiah($p->budget_per_talent) }}</span><span class="text-xs text-ink-600">per talenta</span></p>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-600">
                    <span class="inline-flex items-center gap-1"><x-icon name="users" class="size-4"/>{{ $p->accepted_count }}/{{ $p->talent_needed }} talenta dipilih</span>
                    <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="size-4"/>Batas pengerjaan {{ $p->deadline?->translatedFormat('j M Y') }}</span>
                    @if($p->new_applicants)<span class="inline-flex items-center gap-1 font-bold text-accent-700"><x-icon name="bell" class="size-4"/>{{ $p->new_applicants }} pelamar baru</span>@endif
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-button :href="route('umkm.projects.show', $p)" variant="outline" size="sm">Lihat</x-button>
                    @can('manageApplicants', $p)<x-button :href="route('umkm.projects.applicants', $p)" size="sm" icon="users">Lihat Pelamar</x-button>@endcan
                    @can('update', $p)<x-button :href="route('umkm.projects.edit', $p)" variant="outline" size="sm" icon="pencil">Ubah</x-button>@endcan
                </div>
            </article>
        @empty
            <x-empty-state icon="briefcase" title="Belum ada proyek" text="Mulai dengan menulis apa yang usaha Anda butuhkan. Hanya butuh beberapa menit."><x-button :href="route('umkm.projects.create')" icon="plus">Buat Proyek Pertama</x-button></x-empty-state>
        @endforelse
        {{ $projects->links() }}
    </div>
</x-layouts.umkm>
