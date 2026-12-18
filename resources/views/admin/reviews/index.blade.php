<x-layouts.admin title="Ulasan & Laporan">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold sm:text-4xl">Ulasan &amp; Laporan</h1>
            <p class="mt-1 text-sm text-ink-600 sm:text-base">Moderasi laporan kendala kolaborasi dan ulasan publik.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-export-dropdown route="admin.export" :params="['type' => 'laporan']" label="Ekspor laporan"/>
            <x-export-dropdown route="admin.export" :params="['type' => 'ulasan']" label="Ekspor ulasan"/>
        </div>
    </div>

    <nav class="mt-6 inline-flex rounded-lg border border-line bg-white p-1" aria-label="Tab moderasi">
        @foreach(['laporan' => 'Laporan Masalah', 'ulasan' => 'Ulasan'] as $k => $t)
            <a href="{{ route('admin.reviews.index', ['tab' => $k]) }}"
               @class(['inline-flex min-h-[40px] items-center rounded-md px-5 text-sm font-bold transition', 'bg-forest-700 text-white' => $tab === $k, 'text-ink-600 hover:text-forest-900' => $tab !== $k])>
                {{ $t }}
            </a>
        @endforeach
    </nav>

    @if($tab === 'laporan')
        <div class="mt-5 space-y-4">
            @forelse($reports as $r)
                @php $parties = $r->parties(); $ev = $r->evidence(); @endphp
                <article class="card p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-cream-100 px-2.5 py-1 text-xs font-extrabold text-accent-700">
                                    Dilaporkan oleh {{ $parties['reporter']['role'] }}
                                </span>
                                @if($ev['is_overdue'])
                                    <span class="rounded-md bg-danger-soft px-2.5 py-1 text-xs font-extrabold text-danger">
                                        Lewat deadline {{ $ev['overdue_days'] }} hari
                                    </span>
                                @endif
                                <span class="text-xs font-semibold text-ink-600">
                                    {{ $r->created_at->translatedFormat('j M Y, H:i') }} ({{ $r->created_at->diffForHumans() }})
                                </span>
                            </div>
                            <h2 class="mt-2 text-lg font-extrabold text-forest-900">{{ $r->reason }}</h2>
                            <p class="mt-1 text-sm text-ink-600">
                                Proyek:
                                <a href="{{ route('admin.projects.show', $r->collaboration->project) }}" class="font-bold text-forest-700 hover:underline">{{ $r->collaboration->project->title }}</a>
                                · Nilai: <span class="font-bold text-forest-900">{{ rupiah($r->collaboration->amount) }}</span>
                                · Pengiriman hasil: <span class="font-bold text-forest-900">{{ $ev['submissions_count'] }} kali</span>
                                · Revisi: <span class="font-bold text-forest-900">{{ $ev['revision_count'] }} kali</span>
                                @if($ev['deadline']) · Batas: <span class="font-semibold text-forest-900">{{ $ev['deadline']->translatedFormat('j M Y') }}</span>@endif
                            </p>
                        </div>
                        <x-status-pill :tone="['open' => 'warning', 'reviewing' => 'info', 'resolved' => 'success'][$r->status]" :label="['open' => 'Baru', 'reviewing' => 'Ditinjau', 'resolved' => 'Selesai'][$r->status]"/>
                    </div>

                    {{-- Identitas Pelapor vs Pihak Terkait (otomatis terdeteksi) --}}
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-line bg-cream-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-accent-700">Pelapor · {{ $parties['reporter']['role'] }}</p>
                            <div class="mt-1.5 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    @if($parties['reporter']['url'])
                                        <a href="{{ $parties['reporter']['url'] }}" class="block truncate text-sm font-extrabold text-forest-900 hover:underline">{{ $parties['reporter']['name'] }}</a>
                                    @else
                                        <p class="truncate text-sm font-extrabold text-forest-900">{{ $parties['reporter']['name'] }}</p>
                                    @endif
                                    @if($parties['reporter']['account_name'] !== $parties['reporter']['name'])
                                        <p class="truncate text-xs font-semibold text-ink-600">Akun: {{ $parties['reporter']['account_name'] }}</p>
                                    @endif
                                    <p class="truncate text-xs text-ink-600">{{ $parties['reporter']['email'] }}</p>
                                    @if($parties['reporter']['phone'])
                                        <p class="truncate text-xs font-semibold text-forest-700">{{ $parties['reporter']['phone'] }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-1.5">
                                    @if($parties['reporter']['wa_url'])
                                        <a href="{{ $parties['reporter']['wa_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-forest-700/30 bg-white px-2.5 text-xs font-bold text-forest-700 hover:bg-mint-100">
                                            <x-icon name="message-circle" class="size-3.5"/>WA
                                        </a>
                                    @endif
                                    @if($parties['reporter']['url'])
                                        <a href="{{ $parties['reporter']['url'] }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-line bg-white px-2.5 text-xs font-bold text-forest-700 hover:bg-mint-50">Profil</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-line bg-mint-50/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-forest-700">{{ $parties['counterparty']['role'] }} Terkait</p>
                            <div class="mt-1.5 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    @if($parties['counterparty']['url'])
                                        <a href="{{ $parties['counterparty']['url'] }}" class="block truncate text-sm font-extrabold text-forest-900 hover:underline">{{ $parties['counterparty']['name'] }}</a>
                                    @else
                                        <p class="truncate text-sm font-extrabold text-forest-900">{{ $parties['counterparty']['name'] }}</p>
                                    @endif
                                    @if($parties['counterparty']['subtitle'])
                                        <p class="truncate text-xs font-semibold text-ink-600">{{ $parties['counterparty']['subtitle'] }}</p>
                                    @endif
                                    <p class="truncate text-xs text-ink-600">{{ $parties['counterparty']['email'] }}</p>
                                    @if($parties['counterparty']['phone'])
                                        <p class="truncate text-xs font-semibold text-forest-700">{{ $parties['counterparty']['phone'] }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-1.5">
                                    @if($parties['counterparty']['wa_url'])
                                        <a href="{{ $parties['counterparty']['wa_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-forest-700/30 bg-white px-2.5 text-xs font-bold text-forest-700 hover:bg-mint-100">
                                            <x-icon name="message-circle" class="size-3.5"/>WA
                                        </a>
                                    @endif
                                    @if($parties['counterparty']['url'])
                                        <a href="{{ $parties['counterparty']['url'] }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-line bg-white px-2.5 text-xs font-bold text-forest-700 hover:bg-mint-50">Profil</a>
                                    @endif
                                    @if($parties['counterparty']['role'] === 'Talenta Kreatif' && $r->collaboration?->talentProfile?->user)
                                        <x-warning-modal
                                            :user="$r->collaboration->talentProfile->user"
                                            :project-title="$r->collaboration->project?->title"
                                            :default-preset="$ev['is_overdue'] ? 'deadline' : ($ev['submissions_count'] === 0 ? 'no_progress' : 'low_quality')"
                                            button-class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-accent-500/60 bg-cream-100 px-2.5 text-xs font-bold text-forest-900 transition hover:bg-accent-500/25"/>
                                    @endif
                                    @if($parties['counterparty']['public_url'])
                                        <a href="{{ $parties['counterparty']['public_url'] }}" target="_blank" rel="noopener" class="inline-flex min-h-[36px] items-center rounded-lg border border-line bg-white px-2.5 text-xs font-bold text-ink-600 hover:text-forest-900">Portofolio</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($r->detail)
                        <div class="mt-4 rounded-xl border border-line bg-white p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Detail kendala</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-forest-900">{{ $r->detail }}</p>
                        </div>
                    @endif

                    @if($r->status !== 'resolved')
                        <div x-data="{ o: false }" class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                            @if($r->status === 'open')
                                <form method="POST" action="{{ route('admin.reports.review', $r) }}">@csrf<button class="btn btn-outline btn-sm">Tandai ditinjau</button></form>
                            @endif
                            <button type="button" class="btn btn-primary btn-sm" @click="o = !o">Selesaikan</button>
                            <form x-show="o" x-cloak method="POST" action="{{ route('admin.reports.resolve', $r) }}" class="mt-2 w-full space-y-2.5 rounded-xl border border-line bg-cream-50 p-4">
                                @csrf
                                @if($ev['is_overdue'] && $ev['submissions_count'] === 0)
                                    <p class="rounded-lg border border-danger/20 bg-danger-soft px-3 py-2 text-xs font-bold text-danger">
                                        Catatan sistem: Batas pengerjaan sudah terlewat {{ $ev['overdue_days'] }} hari dan talenta belum pernah mengirim hasil. Jika dikonfirmasi mangkir, pilih opsi Refund di bawah.
                                    </p>
                                @endif
                                <select name="outcome" class="field" aria-label="Keputusan">
                                    <option value="continue" @selected(!($ev['is_overdue'] && $ev['submissions_count'] === 0))>Lanjutkan kolaborasi (dana tetap ditahan sampai konfirmasi)</option>
                                    <option value="refund" @selected($ev['is_overdue'] && $ev['submissions_count'] === 0)>Refund pembayaran &amp; batalkan kolaborasi</option>
                                </select>
                                <textarea name="note" required rows="2" class="field" placeholder="Catatan penyelesaian (dikirim ke pelapor dan pihak terkait)"></textarea>
                                <button class="btn btn-primary btn-sm">Simpan keputusan</button>
                            </form>
                        </div>
                    @elseif($r->resolution_note)
                        <p class="mt-4 rounded-xl border border-forest-700/15 bg-mint-50 p-3.5 text-sm">
                            <span class="font-bold text-forest-700">Penyelesaian{{ $r->handler ? ' oleh '.$r->handler->name : '' }}:</span> {{ $r->resolution_note }}
                        </p>
                    @endif
                </article>
            @empty
                <x-empty-state icon="shield-check" title="Tidak ada laporan" text="Laporan masalah dari UMKM dan kreator akan muncul di sini."/>
            @endforelse
            <div>{{ $reports->links() }}</div>
        </div>
    @else
        <div class="mt-5 space-y-3">
            @forelse($reviews as $v)
                <article class="card flex flex-wrap items-start justify-between gap-4 p-5">
                    <div class="min-w-0 flex-1">
                        <p class="inline-flex items-center gap-1.5 font-extrabold text-accent-700">
                            <x-icon name="star" class="size-4"/>{{ $v->rating }}/5
                            <span class="font-semibold text-ink-600">· {{ $v->reviewer->umkmProfile?->business_name ?? $v->reviewer->name }} untuk {{ $v->reviewee->talentProfile?->display_name ?? $v->reviewee->name }}</span>
                        </p>
                        <p class="mt-1.5 text-sm leading-relaxed text-forest-900">{{ $v->body ?: '(tanpa teks)' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($v->is_hidden)<x-status-pill tone="danger" label="Disembunyikan"/>@endif
                        <form method="POST" action="{{ route('admin.reviews.toggle', $v) }}">@csrf<button class="btn btn-outline btn-sm !min-h-[38px]">{{ $v->is_hidden ? 'Tampilkan' : 'Sembunyikan' }}</button></form>
                    </div>
                </article>
            @empty
                <x-empty-state icon="star" title="Belum ada ulasan"/>
            @endforelse
            <div>{{ $reviews->links() }}</div>
        </div>
    @endif
</x-layouts.admin>
