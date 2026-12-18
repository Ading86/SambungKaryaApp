<x-layouts.admin title="Manajemen Proyek">
    <div>
        <h1 class="text-3xl font-extrabold sm:text-4xl">Manajemen Proyek</h1>
        <p class="mt-1 text-sm text-ink-600 sm:text-base">Pantau dan moderasi postingan proyek dari UMKM.</p>
    </div>

    <form method="GET" class="card mt-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-12" role="search">
        <div class="relative lg:col-span-5">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-400"/>
            <input name="q" value="{{ request('q') }}" placeholder="Cari judul proyek atau nama usaha…" class="field !py-2.5 !pl-10 !text-sm" aria-label="Cari">
        </div>
        <select name="status" class="field !py-2.5 !text-sm lg:col-span-3" aria-label="Status">
            <option value="">Semua status</option>
            @foreach(\App\Enums\ProjectStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <select name="kategori" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((string) request('kategori') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 lg:col-span-2 lg:justify-end">
            <x-button type="submit" size="sm" class="flex-1 lg:flex-initial">Terapkan</x-button>
        </div>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-sm">
                <thead class="border-b border-line bg-cream-50/90 text-left text-xs font-bold uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-5 py-3.5">Proyek &amp; UMKM</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Anggaran</th>
                        <th class="px-5 py-3.5">Pelamar</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse($projects as $p)
                        <tr class="transition hover:bg-mint-50/35">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.projects.show', $p) }}" class="font-bold text-forest-900 hover:underline">{{ $p->title }}</a>
                                <p class="text-xs text-ink-600">{{ $p->umkmProfile->business_name }}</p>
                            </td>
                            <td class="px-5 py-4 font-medium">{{ $p->category->name }}</td>
                            <td class="px-5 py-4 font-bold tabular-nums">{{ rupiah($p->budget_per_talent) }} <span class="font-normal text-ink-600">× {{ $p->talent_needed }}</span></td>
                            <td class="px-5 py-4 font-semibold">{{ $p->applications_count }}</td>
                            <td class="px-5 py-4">
                                <x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/>
                                @if($p->is_hidden)<x-status-pill tone="danger" label="Disembunyikan" class="ml-1"/>@endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <x-button :href="route('admin.projects.show', $p)" variant="outline" size="sm" class="!min-h-[36px] !px-3.5 !text-xs">Tinjau</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8"><x-empty-state icon="briefcase" title="Tidak ada proyek"/></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $projects->links() }}</div>
</x-layouts.admin>
