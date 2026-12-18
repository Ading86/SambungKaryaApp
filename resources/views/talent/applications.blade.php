<x-layouts.public title="Lamaran Saya">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line pb-5">
            <div>
                <h1 class="text-3xl font-extrabold text-forest-900 sm:text-4xl">Lamaran Saya</h1>
                <p class="mt-1 text-sm text-ink-600">Pantau status lamaran dan lanjutkan ke ruang pekerjaan bila sudah diterima UMKM.</p>
            </div>
            <x-button :href="route('talent.explore')" variant="outline" size="sm" icon="search">Cari Proyek Lain</x-button>
        </div>

        <nav class="mt-5 flex gap-2 overflow-x-auto pb-1" aria-label="Status lamaran">
            @foreach(['dikirim' => 'Dikirim', 'dipertimbangkan' => 'Dipertimbangkan', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $t)
                <a href="{{ route('talent.applications', ['tab' => $k]) }}"
                   @class(['inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-bold transition-colors', 'border-forest-700 bg-forest-700 text-white' => $tab === $k, 'border-line bg-white text-forest-900 hover:bg-mint-50' => $tab !== $k])>
                    <span>{{ $t }}</span>
                    <span @class(['rounded-full px-2 py-0.5 text-xs tabular-nums', 'bg-white/20 text-white' => $tab === $k, 'bg-mint-50 text-forest-700' => $tab !== $k])>{{ $counts[$map[$k]] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        <div class="mt-5 space-y-3">
            @forelse($apps as $a)
                <article class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                <span class="rounded-md bg-mint-50 px-2.5 py-1 text-forest-700">{{ $a->project->category->name }}</span>
                                <span class="text-ink-600">dikirim {{ $a->created_at->diffForHumans() }}</span>
                            </div>
                            <h2 class="mt-2 truncate text-lg font-extrabold text-forest-900">
                                <a class="hover:underline" href="{{ route('talent.projects.show', $a->project->slug) }}">{{ $a->project->title }}</a>
                            </h2>
                            <p class="text-sm text-ink-600">{{ $a->project->umkmProfile->business_name }}</p>
                        </div>
                        <x-status-pill :tone="status_tone($a->status->value)" :label="$a->status->label()"/>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3.5">
                        <x-button :href="route('talent.projects.show', $a->project->slug)" variant="outline" size="sm">Lihat Proyek</x-button>
                        @if($a->collaboration && $a->status->value === 'accepted')
                            <x-button :href="route('talent.jobs.show', $a->collaboration)" size="sm" arrow>Buka Pekerjaan</x-button>
                        @endif
                        @if(in_array($a->status->value, ['submitted', 'shortlisted'], true))
                            <x-confirm-form :action="route('talent.applications.withdraw', $a)" label="Tarik lamaran" variant="danger" title="Tarik lamaran ini?" text="Anda tidak bisa melamar proyek ini lagi setelah ditarik." confirm="Ya, tarik"/>
                        @endif
                    </div>
                </article>
            @empty
                <x-empty-state icon="send" title="Belum ada lamaran di tab ini" text="Jelajahi proyek terbuka dari UMKM Bogor dan kirim lamaran Anda.">
                    <x-button :href="route('talent.explore')" size="sm">Jelajahi Proyek</x-button>
                </x-empty-state>
            @endforelse
            <div class="pt-2">{{ $apps->links() }}</div>
        </div>
    </div>
</x-layouts.public>
