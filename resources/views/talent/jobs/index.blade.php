<x-layouts.public title="Pekerjaan Saya">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line pb-5">
            <div>
                <h1 class="text-3xl font-extrabold text-forest-900 sm:text-4xl">Pekerjaan Saya</h1>
                <p class="mt-1 text-sm text-ink-600">Kirim hasil kerja, pantau permintaan revisi, dan lihat status pencairan dana.</p>
            </div>
        </div>

        <nav class="mt-5 flex gap-2" aria-label="Filter pekerjaan">
            @foreach(['berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $k => $t)
                <a href="{{ route('talent.jobs', ['tab' => $k]) }}"
                   @class(['inline-flex min-h-[44px] items-center rounded-full border px-5 text-sm font-bold transition-colors', 'border-forest-700 bg-forest-700 text-white' => $tab === $k, 'border-line bg-white text-forest-900 hover:bg-mint-50' => $tab !== $k])>
                    {{ $t }}
                </a>
            @endforeach
        </nav>

        <div class="mt-5 space-y-3">
            @forelse($jobs as $j)
                <a href="{{ route('talent.jobs.show', $j) }}" class="card card-hover flex flex-wrap items-center justify-between gap-4 p-5">
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-extrabold text-forest-900">{{ $j->project->title }}</h2>
                        <p class="mt-1 text-sm text-ink-600">{{ $j->project->umkmProfile->business_name }} · batas pengerjaan {{ $j->project->deadline?->translatedFormat('j M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-4 text-right">
                        <div>
                            <x-status-pill :tone="status_tone($j->status->value)" :label="$j->status->label()"/>
                            <p class="mt-1.5 text-base font-extrabold text-forest-900 tabular-nums">{{ rupiah($j->talent_net) }}</p>
                        </div>
                        <x-icon name="chevron-right" class="size-5 text-ink-600"/>
                    </div>
                </a>
            @empty
                <x-empty-state icon="briefcase" title="Belum ada pekerjaan" text="Pekerjaan muncul di sini setelah lamaran Anda diterima dan dipilih UMKM."/>
            @endforelse
            <div class="pt-2">{{ $jobs->links() }}</div>
        </div>
    </div>
</x-layouts.public>
