<x-layouts.umkm title="Kolaborasi">
    <h1 class="text-3xl sm:text-4xl">Kolaborasi</h1><p class="mt-1 text-ink-600">Pantau pekerjaan setiap talenta yang Anda pilih.</p>
    <nav class="mt-6 flex gap-2 overflow-x-auto pb-1">@foreach(['berjalan' => 'Berjalan', 'tindakan' => 'Perlu tindakan', 'selesai' => 'Selesai'] as $k => $t)<a href="{{ route('umkm.collaborations.index', ['tab' => $k]) }}" @class(['inline-flex min-h-[44px] shrink-0 items-center rounded-full px-4 text-sm font-bold', 'bg-forest-700 text-white' => $tab === $k, 'bg-white hover:bg-mint-100' => $tab !== $k])>{{ $t }}</a>@endforeach</nav>
    <div class="mt-5 space-y-3">
        @forelse($collabs as $c)
            <a href="{{ route('umkm.collaborations.show', $c) }}" class="card flex flex-wrap items-center gap-4 p-5 transition hover:border-forest-700/35">
                <x-avatar :user="$c->talentProfile->user" :name="$c->talentProfile->display_name" size="size-12"/>
                <div class="min-w-0 flex-1"><h2 class="truncate text-lg">{{ $c->talentProfile->display_name }}</h2><p class="truncate text-sm text-ink-600">{{ $c->project->title }}</p></div>
                <div class="text-right"><x-status-pill :tone="status_tone($c->status->value)" :label="$c->status->label()"/><p class="mt-1 text-sm font-bold">{{ rupiah($c->amount) }}</p></div></a>
        @empty<x-empty-state icon="handshake" title="Belum ada kolaborasi" text="Kolaborasi dimulai setelah Anda memilih talenta dari daftar pelamar."><x-button :href="route('umkm.applicants.index')" size="sm">Lihat pelamar</x-button></x-empty-state>@endforelse
        {{ $collabs->links() }}
    </div>
</x-layouts.umkm>
