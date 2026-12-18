<x-layouts.umkm :title="$project->title">
    <a href="{{ route('umkm.projects.index') }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>Semua proyek</a>
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><span class="rounded-md bg-mint-50 px-2.5 py-1 text-xs font-bold text-forest-700">{{ $project->category->name }}</span>
            <x-status-pill :tone="status_tone($project->status->value)" :label="$project->status->label()"/>
            @if($project->is_hidden)<x-status-pill tone="danger" label="Disembunyikan admin"/>@endif</div>
            <h1 class="mt-3 text-3xl sm:text-4xl">{{ $project->title }}</h1></div>
        <div class="flex flex-wrap gap-2">
            @can('update', $project)<x-button :href="route('umkm.projects.edit', $project)" variant="outline" size="sm" icon="pencil">Ubah</x-button>@endcan
            @can('publish', $project)<form method="POST" action="{{ route('umkm.projects.publish', $project) }}">@csrf<x-button type="submit" size="sm" icon="send">Terbitkan</x-button></form>@endcan
            @can('close', $project)
                <x-confirm-form :action="route('umkm.projects.close', $project)" label="Tutup rekrutmen" icon="lock" title="Tutup rekrutmen?"
                    :text="$project->accepted_count > 0 ? 'Pelamar yang belum dipilih akan ditolak dan proyek mulai dikerjakan.' : 'Belum ada talenta dipilih, jadi proyek akan ditutup.'" confirm="Ya, tutup"/>
            @endcan
            @can('delete', $project)
                <x-confirm-form :action="route('umkm.projects.destroy', $project)" method="DELETE" label="Hapus" icon="trash-2" variant="danger" title="Hapus proyek ini?" text="Proyek akan dihapus dari daftar Anda." confirm="Ya, hapus"/>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            <section class="card p-6"><h2 class="text-lg">Kebutuhan</h2><p class="mt-2 whitespace-pre-line text-ink-600">{{ $project->description }}</p>
                <h3 class="mt-5 text-base">Hasil yang diharapkan</h3><p class="mt-1 whitespace-pre-line text-ink-600">{{ $project->expected_output }}</p></section>
            @if($project->attachments->isNotEmpty())
                <section class="card p-6"><h2 class="text-lg">Lampiran</h2><ul class="mt-3 space-y-2">
                    @foreach($project->attachments as $a)<li><a href="{{ route('attachments.show', $a) }}" class="inline-flex min-h-[44px] items-center gap-2 font-semibold text-forest-700 underline"><x-icon name="paperclip" class="size-4"/>{{ $a->original_name }}</a></li>@endforeach</ul></section>
            @endif
        </div>
        <aside class="space-y-4">
            <div class="card p-5">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-600">Anggaran per talenta</dt><dd class="font-extrabold">{{ rupiah($project->budget_per_talent) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Total estimasi</dt><dd class="font-extrabold">{{ rupiah($project->total_budget) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Talenta dipilih</dt><dd class="font-bold">{{ $project->accepted_count }} dari {{ $project->talent_needed }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Cara pengerjaan</dt><dd class="font-bold">{{ $project->work_mode->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Lokasi</dt><dd class="font-bold">{{ $project->region?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Batas melamar</dt><dd class="font-bold">{{ $project->apply_until?->translatedFormat('j M Y') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-600">Batas pengerjaan</dt><dd class="font-bold">{{ $project->deadline?->translatedFormat('j M Y') }}</dd></div>
                </dl>
            </div>
            <div class="card p-5"><p class="text-sm text-ink-600">Pelamar</p><p class="text-3xl font-extrabold">{{ $project->total_applicants }}</p>
                @if($project->new_applicants)<p class="text-sm font-bold text-accent-700">{{ $project->new_applicants }} belum dilihat</p>@endif
                <x-button :href="route('umkm.projects.applicants', $project)" class="mt-3 w-full" icon="users" arrow>Lihat Pelamar</x-button></div>
        </aside>
    </div>
</x-layouts.umkm>
