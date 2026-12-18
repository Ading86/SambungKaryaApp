<x-layouts.umkm title="Pelamar">
    <h1 class="text-3xl sm:text-4xl">Pelamar</h1><p class="mt-1 text-ink-600">Pilih proyek untuk melihat dan membandingkan pelamarnya.</p>
    <div class="mt-6 space-y-3">
        @forelse($projects as $p)
            <a href="{{ route('umkm.projects.applicants', $p) }}" class="card flex items-center justify-between gap-4 p-5 transition hover:border-forest-700/35">
                <div class="min-w-0"><span class="inline-block rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $p->category->name }}</span><h2 class="mt-2 truncate text-lg">{{ $p->title }}</h2>
                    <p class="text-sm text-ink-600">{{ $p->total_applicants }} pelamar · {{ $p->accepted_count }}/{{ $p->talent_needed }} dipilih</p>
                    @if($p->applications->isNotEmpty())
                        @php
                            $names = $p->applications->map(fn ($a) => $a->talentProfile?->display_name)->filter()->values();
                            $shown = $names->take(3)->implode(', ');
                            $more = $names->count() > 3 ? ' +'.($names->count() - 3).' lainnya' : '';
                        @endphp
                        <p class="mt-1 truncate text-xs font-semibold text-forest-700">Pelamar baru: {{ $shown }}{{ $more }}</p>
                    @endif
                </div>
                @if($p->new_applicants)<x-status-pill tone="warning" :label="$p->new_applicants.' baru'"/>@endif<x-icon name="chevron-right" class="size-5 text-ink-600"/>
            </a>
        @empty
            <x-empty-state icon="users" title="Belum ada pelamar" text="Pelamar akan muncul di sini setelah proyek Anda diterbitkan."><x-button :href="route('umkm.projects.index')" variant="outline" size="sm">Lihat proyek saya</x-button></x-empty-state>
        @endforelse
    </div>
</x-layouts.umkm>
