<x-layouts.admin title="Pencarian">
    <h1 class="text-3xl">Hasil untuk "{{ $q }}"</h1>
    @if($q === '')<x-empty-state class="mt-5" icon="search" title="Ketik kata kunci" text="Cari pengguna, proyek, atau laporan."/>@else
    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        <section class="card p-5"><h2 class="text-lg">Pengguna</h2><ul class="mt-3 space-y-1 text-sm">@forelse($users as $u)<li><a class="inline-flex min-h-[44px] items-center font-semibold hover:underline" href="{{ $u->isUmkm() ? route('admin.umkm.show', $u) : route('admin.creators.show', $u) }}">{{ $u->displayName() }} <span class="ml-2 text-ink-600">{{ $u->email }}</span></a></li>@empty<li class="text-ink-600">Tidak ada.</li>@endforelse</ul></section>
        <section class="card p-5"><h2 class="text-lg">Proyek</h2><ul class="mt-3 space-y-1 text-sm">@forelse($projects as $p)<li><a class="inline-flex min-h-[44px] items-center font-semibold hover:underline" href="{{ route('admin.projects.show', $p) }}">{{ $p->title }}</a></li>@empty<li class="text-ink-600">Tidak ada.</li>@endforelse</ul></section>
        <section class="card p-5"><h2 class="text-lg">Laporan</h2><ul class="mt-3 space-y-1 text-sm">@forelse($reports as $r)<li><a class="inline-flex min-h-[44px] items-center font-semibold hover:underline" href="{{ route('admin.reviews.index', ['tab' => 'laporan']) }}">{{ $r->reason }}</a></li>@empty<li class="text-ink-600">Tidak ada.</li>@endforelse</ul></section>
    </div>@endif
</x-layouts.admin>
