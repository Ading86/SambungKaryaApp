<x-layouts.admin title="Audit Trail">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold sm:text-4xl">Audit Trail</h1>
            <p class="mt-1 text-sm text-ink-600 sm:text-base">Jejak rekaman aktivitas pengguna, transaksi keuangan, moderasi, dan perubahan sistem.</p>
        </div>
        <x-export-dropdown route="admin.audit.export" :params="request()->query()"/>
    </div>

    <section class="card mt-6 grid divide-y divide-line overflow-hidden sm:grid-cols-2 sm:divide-x xl:grid-cols-4 xl:divide-y-0" aria-label="Ringkasan audit trail">
        @foreach([
            ['Total log tercatat', $stats['total'], 'history', 'bg-mint-50 text-forest-700'],
            ['Aktivitas hari ini', $stats['today'], 'activity', 'bg-cream-100 text-accent-700'],
            ['Aksi admin & verifikasi', $stats['admin'], 'shield-check', 'bg-mint-50 text-forest-700'],
            ['Aktivitas keuangan', $stats['finance'], 'wallet', 'bg-info-soft text-info'],
        ] as [$l, $v, $i, $cls])
            <div class="p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-lg {{ $cls }}"><x-icon :name="$i" class="size-5"/></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-ink-600">Log</span>
                </div>
                <p class="mt-3 text-2xl font-extrabold tracking-tight text-forest-900 tabular-nums sm:text-3xl" data-count="{{ $v }}">{{ number_format($v, 0, ',', '.') }}</p>
                <p class="mt-0.5 text-sm font-medium text-ink-600">{{ $l }}</p>
            </div>
        @endforeach
    </section>

    <form method="GET" class="card mt-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-12" role="search">
        <div class="relative lg:col-span-4">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-400"/>
            <input name="q" value="{{ request('q') }}" placeholder="Cari aktor, kode aksi, atau metadata…" class="field !py-2.5 !pl-10 !text-sm" aria-label="Cari log">
        </div>
        <select name="modul" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Modul">
            <option value="">Semua modul</option>
            @foreach($modules as $k => $t)
                <option value="{{ $k }}" @selected(request('modul') === $k)>{{ $t }}</option>
            @endforeach
        </select>
        <select name="actor" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Aktor">
            <option value="">Semua aktor</option>
            <option value="system" @selected(request('actor') === 'system')>Sistem / Otomatis</option>
            @foreach($actors as $a)
                <option value="{{ $a->id }}" @selected((string) request('actor') === (string) $a->id)>{{ $a->name }} ({{ $a->role->label() }})</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ request('dari') }}" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Dari tanggal" title="Dari tanggal">
        <input type="date" name="sampai" value="{{ request('sampai') }}" class="field !py-2.5 !text-sm lg:col-span-2" aria-label="Sampai tanggal" title="Sampai tanggal">
        <div class="flex gap-2 sm:col-span-2 lg:col-span-12">
            <x-button type="submit" size="sm" icon="search">Terapkan</x-button>
            @if(collect(request()->only(['q', 'modul', 'actor', 'dari', 'sampai']))->filter()->isNotEmpty())
                <x-button :href="route('admin.audit.index')" variant="outline" size="sm">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-sm">
                <thead class="border-b border-line bg-cream-50/90 text-left text-xs font-bold uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Aktor</th>
                        <th class="px-5 py-3.5">Aktivitas &amp; Modul</th>
                        <th class="px-5 py-3.5">Subjek</th>
                        <th class="px-5 py-3.5">Perubahan Status</th>
                        <th class="px-5 py-3.5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse($logs as $log)
                        @php $p = $log->presented; @endphp
                        <tr x-data="{ open: false }" class="align-top transition hover:bg-mint-50/30">
                            <td class="whitespace-nowrap px-5 py-4 text-xs">
                                <p class="font-bold text-forest-900 tabular-nums">{{ $log->created_at?->format('d M Y, H:i:s') }}</p>
                                <p class="mt-0.5 text-ink-400">{{ $log->created_at?->diffForHumans() }}</p>
                            </td>

                            <td class="px-5 py-4">
                                @if($log->actor)
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :user="$log->actor" size="size-8" class="!rounded-lg"/>
                                        <div class="min-w-0">
                                            <p class="truncate font-bold text-forest-900">{{ $log->actor->name }}</p>
                                            <p class="text-[11px] font-semibold text-ink-600">{{ $log->actor->role->label() }}</p>
                                        </div>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-mint-50 px-2.5 py-1 text-xs font-bold text-ink-600">
                                        <x-icon name="cpu" class="size-3.5"/>Sistem / Otomatis
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-pill :tone="$p['tone']" :label="$p['label']"/>
                                    <span class="rounded-md bg-cream-100 px-2 py-0.5 text-[11px] font-semibold text-ink-600">{{ $p['module'] }}</span>
                                </div>
                                <p class="mt-1 font-mono text-[11px] text-ink-400">{{ $log->action }}</p>
                            </td>

                            <td class="px-5 py-4">
                                @if($p['subject_url'])
                                    <a href="{{ $p['subject_url'] }}" class="font-semibold text-forest-700 hover:underline">{{ $p['subject_label'] }}</a>
                                @else
                                    <span class="font-medium text-forest-900">{{ $p['subject_label'] }}</span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if($log->from_status || $log->to_status)
                                    <div class="inline-flex flex-wrap items-center gap-1.5 text-xs font-bold">
                                        @if($log->from_status)
                                            <span class="rounded-lg bg-cream-100 px-2 py-0.5 font-mono text-ink-600">{{ $log->from_status }}</span>
                                            <x-icon name="arrow-right" class="size-3.5 text-ink-400"/>
                                        @endif
                                        @if($log->to_status)
                                            <span class="rounded-lg bg-mint-100 px-2 py-0.5 font-mono text-forest-700">{{ $log->to_status }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-ink-600">-</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                @if($log->meta || $log->subject_type)
                                    <button type="button" @click="open = !open" class="inline-flex min-h-[34px] items-center gap-1 rounded-full border border-line bg-white px-3 text-xs font-bold text-forest-900 transition hover:bg-mint-50">
                                        <span x-text="open ? 'Tutup' : 'Detail'"></span>
                                        <x-icon name="chevron-down" class="size-3.5 transition" ::class="open && 'rotate-180'"/>
                                    </button>
                                    <div x-show="open" x-cloak class="ml-auto mt-3 max-w-[280px] rounded-xl border border-line bg-cream-50 p-3 text-left text-xs">
                                        @if($log->subject_type)
                                            <p class="font-mono text-[11px] text-ink-600">Target: {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</p>
                                        @endif
                                        @if($log->meta)
                                            <pre class="mt-1.5 overflow-x-auto rounded-lg bg-white p-2.5 font-mono text-[11px] text-forest-900">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-ink-600">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8">
                                <x-empty-state icon="history" title="Belum ada log audit" text="Aktivitas sistem dan perubahan data akan tercatat otomatis di sini."/>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.admin>
