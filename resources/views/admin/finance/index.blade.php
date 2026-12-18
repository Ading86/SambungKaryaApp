<x-layouts.admin title="Transaksi & Payout">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold sm:text-4xl">Transaksi &amp; Payout</h1>
            <p class="mt-1 text-sm text-ink-600 sm:text-base">Kelola pencairan dana ke kreator dan pantau pembayaran Midtrans.</p>
        </div>
        <x-export-dropdown route="admin.export" :params="['type' => 'transaksi']"/>
    </div>

    <section class="card mt-6 grid divide-y divide-line overflow-hidden sm:grid-cols-2 sm:divide-x xl:grid-cols-4 xl:divide-y-0" aria-label="Ringkasan keuangan">
        @foreach([
            ['Total dibayar UMKM', $totals['gross'], 'wallet', 'bg-mint-50 text-forest-700'],
            ['Pendapatan platform (fee)', $totals['fee'], 'trending-up', 'bg-mint-50 text-forest-700'],
            [$counts['payout'] ? 'Antrean payout · '.$counts['payout'].' belum dikirim' : 'Antrean payout', $totals['queued'], 'clock', 'bg-cream-100 text-accent-700'],
            ['Sudah dicairkan', $totals['transferred'], 'circle-check', 'bg-mint-50 text-forest-700'],
        ] as [$l, $v, $i, $cls])
            <div class="p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-lg {{ $cls }}"><x-icon :name="$i" class="size-5"/></span>
                    <span class="text-xs font-bold text-ink-600">IDR</span>
                </div>
                <p class="mt-3 text-xl font-extrabold tracking-tight text-forest-900 tabular-nums sm:text-2xl">{{ rupiah($v) }}</p>
                <p class="mt-0.5 text-sm font-medium text-ink-600">{{ $l }}</p>
            </div>
        @endforeach
    </section>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @php
            $tabs = [
                'payout' => ['Antrean Payout', $counts['payout']],
                'transaksi' => ['Pembayaran Midtrans', 0],
                'refund' => ['Refund', $counts['refund']],
            ];
        @endphp
        <nav class="flex flex-wrap gap-1 rounded-2xl border border-line bg-white p-1 shadow-sm sm:inline-flex sm:rounded-full" aria-label="Tab transaksi">
            @foreach($tabs as $k => [$label, $badge])
                <a href="{{ route('admin.finance.index', ['tab' => $k]) }}"
                   @class([
                       'inline-flex min-h-[40px] items-center gap-2 rounded-full px-5 text-sm font-bold transition',
                       'bg-forest-700 text-white shadow-sm' => $tab === $k,
                       'text-ink-600 hover:text-forest-900' => $tab !== $k,
                   ])>
                    <span>{{ $label }}</span>
                    @if($badge > 0)
                        <span class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-accent-500 px-1.5 py-0.5 text-[11px] font-extrabold leading-none text-forest-900 tabular-nums">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    @if($tab === 'payout')
        <div class="mt-5 space-y-4">
            @forelse($payouts as $o)
                <article class="card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <x-avatar :user="$o->talentProfile?->user" :name="$o->talentProfile->display_name" size="size-11" class="!rounded-xl"/>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-extrabold text-forest-900">{{ $o->talentProfile->display_name }}</h2>
                                    <x-status-pill :tone="status_tone($o->status->value)" :label="$o->status->label()"/>
                                </div>
                                <p class="mt-0.5 truncate text-sm text-ink-600">{{ $o->collaboration->project->title }}</p>

                                @php
                                    $bankAccount = $o->bankAccount ?? $o->talentProfile->defaultBankAccount ?? $o->talentProfile->bankAccounts->first();
                                @endphp
                                <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs">
                                    @if($bankAccount)
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-mint-50 px-2.5 py-1 font-bold text-forest-700">
                                            <x-icon name="landmark" class="size-3.5"/>{{ $bankAccount->provider }}
                                        </span>
                                        <span class="font-semibold text-forest-900">{{ $bankAccount->account_name }}</span>
                                        <span class="rounded-md bg-cream-100 px-2 py-0.5 font-mono font-bold text-forest-900">{{ $bankAccount->safeAccountNumber() }}</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-danger-soft px-2.5 py-1 font-bold text-danger">
                                            <x-icon name="triangle-alert" class="size-3.5"/>Talenta belum mengisi rekening
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-600">Nominal Payout</p>
                            <p class="mt-0.5 text-2xl font-extrabold text-forest-700 tabular-nums">{{ rupiah($o->amount) }}</p>
                        </div>
                    </div>

                    @if($o->status->value === 'queued')
                        <form id="payout-form-{{ $o->id }}" method="POST" action="{{ route('admin.payouts.transfer', $o) }}" enctype="multipart/form-data"
                              x-data="{ fileName: '', needProof: false, warnOpen: false, confirmOpen: false }"
                              @submit.prevent="if (!fileName) { needProof = true; warnOpen = true; return; } confirmOpen = true"
                              class="flex flex-col gap-3 border-t border-line/70 bg-cream-50/75 px-5 py-4 sm:flex-row sm:items-end sm:px-6">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <span class="field-label !text-xs">Bukti transfer <span class="text-danger">*</span></span>
                                <label for="pf{{ $o->id }}" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-dashed border-forest-700/35 bg-white px-3.5 py-2 text-sm transition hover:border-forest-700 hover:bg-mint-50/50">
                                    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                                        <x-icon name="upload" class="size-3.5"/>
                                    </span>
                                    <span class="min-w-0 flex-1 truncate text-xs font-semibold" :class="fileName ? 'text-forest-900' : 'text-ink-600'" x-text="fileName || 'Wajib upload bukti transfer (JPG, PNG, PDF)…'"></span>
                                    <input id="pf{{ $o->id }}" type="file" name="proof" accept="image/*,application/pdf" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''; if (fileName) needProof = false">
                                </label>
                                <p x-show="needProof" x-cloak class="mt-1 text-xs font-semibold text-danger">Bukti transfer wajib diunggah sebelum menandai ditransfer.</p>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm shrink-0 whitespace-nowrap">
                                <x-icon name="circle-check" class="size-4"/>Tandai Ditransfer
                            </button>

                            <template x-teleport="body">
                                <div x-show="warnOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="alertdialog" aria-modal="true">
                                    <div class="absolute inset-0 bg-forest-900/50" @click="warnOpen = false" x-transition.opacity></div>
                                    <div x-show="warnOpen" x-transition:enter="transition duration-200" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                                         x-trap.noscroll="warnOpen" @keydown.escape.window="warnOpen = false"
                                         class="card relative w-full max-w-md p-6 text-center shadow-lift">
                                        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-cream-100 text-accent-700">
                                            <x-icon name="triangle-alert" class="size-8"/>
                                        </div>
                                        <h3 class="mt-4 text-xl font-extrabold text-forest-900">Bukti Transfer Belum Diunggah</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-ink-600">
                                            Silakan unggah foto atau PDF bukti transfer terlebih dahulu sebelum menandai payout selesai.
                                        </p>
                                        <div class="mt-6 flex justify-center">
                                            <button type="button" @click="warnOpen = false" class="btn btn-primary btn-sm">Mengerti</button>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-teleport="body">
                                <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="dialog" aria-modal="true">
                                    <div class="absolute inset-0 bg-forest-900/50" @click="confirmOpen = false" x-transition.opacity></div>
                                    <div x-show="confirmOpen" x-transition:enter="transition duration-200" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                                         x-trap.noscroll="confirmOpen" @keydown.escape.window="confirmOpen = false"
                                         class="card relative w-full max-w-md p-6 text-center shadow-lift">
                                        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-mint-100 text-forest-700">
                                            <x-icon name="circle-check" class="size-8"/>
                                        </div>
                                        <h3 class="mt-4 text-xl font-extrabold text-forest-900">Konfirmasi Payout</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-ink-600">
                                            Tandai payout sebesar <strong class="text-forest-900">{{ rupiah($o->amount) }}</strong> untuk <strong class="text-forest-900">{{ $o->talentProfile->display_name }}</strong> sudah ditransfer dan kirim bukti (<span class="font-semibold text-forest-900" x-text="fileName"></span>) ke email talenta?
                                        </p>
                                        <div class="mt-6 flex flex-col-reverse justify-center gap-2 sm:flex-row">
                                            <button type="button" @click="confirmOpen = false" class="btn btn-outline btn-sm">Batal</button>
                                            <button type="button" @click="confirmOpen = false; document.getElementById('payout-form-{{ $o->id }}').submit()" class="btn btn-primary btn-sm">
                                                <x-icon name="circle-check" class="size-4"/>Ya, Tandai Ditransfer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </form>
                    @elseif($o->proof_path)
                        <div class="flex items-center justify-between border-t border-line/70 bg-mint-50/50 px-5 py-3 sm:px-6">
                            <span class="text-xs font-semibold text-ink-600">Bukti transfer tersedia</span>
                            <a href="{{ route('admin.payouts.proof', $o) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 hover:underline">
                                <x-icon name="download" class="size-4"/>Unduh bukti transfer
                            </a>
                        </div>
                    @endif
                </article>
            @empty
                <x-empty-state icon="wallet" title="Belum ada antrean payout" text="Payout muncul setelah UMKM mengonfirmasi hasil kerja."/>
            @endforelse
            <div>{{ $payouts->links() }}</div>
        </div>
    @elseif($tab === 'transaksi')
        <div class="card mt-5 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="border-b border-line bg-cream-50/90 text-left text-xs font-bold uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-5 py-3.5">Invoice &amp; Waktu</th>
                            <th class="px-5 py-3.5">Proyek &amp; UMKM</th>
                            <th class="px-5 py-3.5">Dibayar</th>
                            <th class="px-5 py-3.5">Fee (5%)</th>
                            <th class="px-5 py-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/70">
                        @forelse($payments as $p)
                            <tr class="transition hover:bg-mint-50/35">
                                <td class="px-5 py-4 font-mono text-xs">
                                    <span class="font-bold text-forest-900">{{ $p->invoice_no }}</span>
                                    <span class="mt-0.5 block text-ink-600">{{ $p->created_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-forest-900">{{ $p->collaboration->project->title }}</p>
                                    <p class="text-xs text-ink-600">{{ $p->collaboration->project->umkmProfile->business_name }}</p>
                                </td>
                                <td class="px-5 py-4 font-extrabold text-forest-900 tabular-nums">{{ rupiah($p->gross_amount) }}</td>
                                <td class="px-5 py-4 font-semibold text-forest-700 tabular-nums">{{ rupiah($p->platform_fee) }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/>
                                        @if($p->status->value === 'paid' && $p->collaboration->isOverdue())
                                            <x-status-pill tone="danger" :label="'Lewat deadline '.$p->collaboration->overdueDays().'h'"/>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-8"><x-empty-state icon="wallet" title="Belum ada transaksi"/></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    @else
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
                @foreach(['all' => 'Semua', 'ready' => 'Siap Refund', 'attention' => 'Perlu Tinjauan', 'done' => 'Sudah Direfund'] as $fk => $fl)
                    <a href="{{ route('admin.finance.index', ['tab' => 'refund', 'rf' => $fk]) }}"
                       @class([
                           'inline-flex min-h-[36px] items-center gap-1.5 rounded-full border px-3.5 text-xs font-bold transition',
                           'border-forest-700 bg-forest-700 text-white' => $rf === $fk,
                           'border-line bg-white text-ink-600 hover:border-forest-700 hover:text-forest-900' => $rf !== $fk,
                       ])>
                        <span>{{ $fl }}</span>
                        @if($fk === 'ready' && $counts['refund'] > 0)
                            <span class="rounded-full bg-accent-500 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-forest-900 tabular-nums">{{ $counts['refund'] }}</span>
                        @elseif($fk === 'attention' && ($counts['attention'] ?? 0) > 0)
                            <span class="rounded-full bg-cream-100 px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-forest-900 tabular-nums">{{ $counts['attention'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
            <p class="text-xs font-medium text-ink-600">Transfer dana pengembalian dilakukan manual langsung ke rekening/e-wallet UMKM melalui koordinasi WhatsApp.</p>
        </div>

        <div class="mt-4 space-y-4">
            @forelse($refunds as $p)
                @php
                    $collab = $p->collaboration;
                    $project = $collab?->project;
                    $umkm = $project?->umkmProfile;
                    $talent = $collab?->talentProfile;
                    $openIssue = $collab?->issueReports?->first();
                    $isOverdue = $p->status->value === 'paid' && ($collab?->isOverdue() ?? false);
                    $refundLog = $refundLogs->get($p->id);
                    $umkmWa = whatsapp_url($umkm?->phone, 'Halo '.($umkm?->business_name ?? 'UMKM').', kami dari tim SambungKarya berkoordinasi terkait pembayaran '.$p->invoice_no.' untuk proyek "'.($project?->title ?? '').'".');
                @endphp
                <article class="card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-cream-100 px-2 py-0.5 font-mono text-xs font-bold text-forest-900">{{ $p->invoice_no }}</span>
                                <x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/>
                                @if($p->status->value === 'paid' && $openIssue)
                                    <x-status-pill tone="danger" label="Ada laporan kendala"/>
                                @endif
                                @if($isOverdue)
                                    <x-status-pill tone="danger" :label="'Lewat deadline '.$collab->overdueDays().'h'"/>
                                @endif
                            </div>

                            <div>
                                <h2 class="text-base font-extrabold text-forest-900">{{ $project?->title ?? 'Proyek tidak tersedia' }}</h2>
                                <p class="mt-0.5 text-sm text-ink-600">
                                    UMKM: <span class="font-semibold text-forest-900">{{ $umkm?->business_name ?? '-' }}</span>
                                    <span class="mx-1.5 text-line">|</span>
                                    Talenta: <span class="font-semibold text-forest-900">{{ $talent?->display_name ?? '-' }}</span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-600">
                                <span>Dibayar: <strong class="text-forest-900">{{ ($p->paid_at ?? $p->created_at)->format('d/m/Y H:i') }}</strong></span>
                                <span class="text-line">|</span>
                                <span>Status kolaborasi: <strong class="text-forest-900">{{ $collab?->status?->label() ?? '-' }}</strong></span>
                                @if($openIssue)
                                    <a href="{{ route('admin.reviews.index', ['tab' => 'laporan']) }}" class="inline-flex items-center gap-1 font-bold text-forest-700 underline underline-offset-4">
                                        Lihat laporan kendala
                                    </a>
                                @endif
                                @if($umkmWa)
                                    <a href="{{ $umkmWa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-mint-50 px-2.5 py-1 font-bold text-forest-700 hover:bg-mint-100">
                                        <x-icon name="message-circle" class="size-3.5"/>Hubungi UMKM
                                    </a>
                                @endif
                                @if($p->status->value === 'paid' && $talent?->user)
                                    <x-warning-modal
                                        :user="$talent->user"
                                        :project-title="$project?->title"
                                        :default-preset="$isOverdue ? 'deadline' : 'no_progress'"
                                        label="Beri Peringatan Kreator"
                                        button-class="inline-flex items-center gap-1 rounded-lg border border-accent-500/60 bg-cream-100 px-2.5 py-1 text-xs font-bold text-forest-900 transition hover:bg-accent-500/25"/>
                                @endif
                            </div>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-600">Nominal Refund</p>
                            <p class="mt-0.5 text-2xl font-extrabold text-forest-900 tabular-nums">{{ rupiah($p->gross_amount) }}</p>
                            <p class="mt-0.5 text-xs font-medium text-ink-600">Termasuk fee {{ rupiah($p->platform_fee) }}</p>
                        </div>
                    </div>

                    @if($p->status->value === 'paid' && $collab && $collab->status->value !== 'completed')
                        <form id="refund-form-{{ $p->id }}" method="POST" action="{{ route('admin.payments.refund', $p) }}" enctype="multipart/form-data"
                              x-data="{ fileName: '', needProof: false, warnOpen: false, confirmOpen: false }"
                              @submit.prevent="if (!fileName) { needProof = true; warnOpen = true; return; } confirmOpen = true"
                              class="flex flex-col gap-3 border-t border-line/70 bg-cream-50/75 px-5 py-4 sm:flex-row sm:items-end sm:px-6">
                            @csrf
                            <div class="min-w-0 flex-1">
                                <label class="field-label !text-xs" for="rf-note-{{ $p->id }}">Alasan refund <span class="text-danger">*</span></label>
                                <input id="rf-note-{{ $p->id }}" name="note" required maxlength="500"
                                       class="field !py-2.5 !text-sm"
                                       placeholder="Contoh: Talenta melewati deadline / kesepakatan batal">
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="field-label !text-xs">Bukti transfer refund <span class="text-danger">*</span></span>
                                <label for="rf-pf-{{ $p->id }}" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-xl border border-dashed border-forest-700/35 bg-white px-3.5 py-2 text-sm transition hover:border-forest-700 hover:bg-mint-50/50">
                                    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-mint-100 text-forest-700">
                                        <x-icon name="upload" class="size-3.5"/>
                                    </span>
                                    <span class="min-w-0 flex-1 truncate text-xs font-semibold" :class="fileName ? 'text-forest-900' : 'text-ink-600'" x-text="fileName || 'Wajib upload bukti refund (JPG, PNG, PDF)…'"></span>
                                    <input id="rf-pf-{{ $p->id }}" type="file" name="proof" accept="image/*,application/pdf" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''; if (fileName) needProof = false">
                                </label>
                                <p x-show="needProof" x-cloak class="mt-1 text-xs font-semibold text-danger">Bukti transfer refund wajib diunggah sebelum memproses refund.</p>
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm shrink-0 whitespace-nowrap">
                                <x-icon name="rotate-ccw" class="size-4"/>Proses Refund
                            </button>

                            <template x-teleport="body">
                                <div x-show="warnOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="alertdialog" aria-modal="true">
                                    <div class="absolute inset-0 bg-forest-900/50" @click="warnOpen = false" x-transition.opacity></div>
                                    <div x-show="warnOpen" x-transition:enter="transition duration-200" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                                         x-trap.noscroll="warnOpen" @keydown.escape.window="warnOpen = false"
                                         class="card relative w-full max-w-md p-6 text-center shadow-lift">
                                        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-cream-100 text-accent-700">
                                            <x-icon name="triangle-alert" class="size-8"/>
                                        </div>
                                        <h3 class="mt-4 text-xl font-extrabold text-forest-900">Bukti Refund Belum Diunggah</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-ink-600">
                                            Silakan unggah foto atau PDF bukti transfer refund terlebih dahulu sebelum memproses refund.
                                        </p>
                                        <div class="mt-6 flex justify-center">
                                            <button type="button" @click="warnOpen = false" class="btn btn-primary btn-sm">Mengerti</button>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-teleport="body">
                                <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="dialog" aria-modal="true">
                                    <div class="absolute inset-0 bg-forest-900/50" @click="confirmOpen = false" x-transition.opacity></div>
                                    <div x-show="confirmOpen" x-transition:enter="transition duration-200" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                                         x-trap.noscroll="confirmOpen" @keydown.escape.window="confirmOpen = false"
                                         class="card relative w-full max-w-md p-6 text-center shadow-lift">
                                        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-danger-soft text-danger">
                                            <x-icon name="rotate-ccw" class="size-8"/>
                                        </div>
                                        <h3 class="mt-4 text-xl font-extrabold text-forest-900">Konfirmasi Refund Dana</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-ink-600">
                                            Tandai pembayaran <strong class="text-forest-900">{{ rupiah($p->gross_amount) }}</strong> untuk <strong class="text-forest-900">{{ $umkm?->business_name ?? 'UMKM' }}</strong> sudah direfund, lepas slot proyek, dan kirim bukti (<span class="font-semibold text-forest-900" x-text="fileName"></span>) ke email UMKM?
                                        </p>
                                        <div class="mt-6 flex flex-col-reverse justify-center gap-2 sm:flex-row">
                                            <button type="button" @click="confirmOpen = false" class="btn btn-outline btn-sm">Batal</button>
                                            <button type="button" @click="confirmOpen = false; document.getElementById('refund-form-{{ $p->id }}').submit()" class="btn btn-danger btn-sm">
                                                <x-icon name="rotate-ccw" class="size-4"/>Ya, Proses Refund
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </form>
                    @elseif($p->status->value === 'refunded')
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line/70 bg-mint-50/50 px-5 py-3 text-xs sm:px-6">
                            <div class="flex flex-wrap items-center gap-3 text-forest-900">
                                <span class="inline-flex items-center gap-1 font-bold text-forest-700">
                                    <x-icon name="circle-check" class="size-4"/>Sudah direfund ke UMKM
                                </span>
                                @if(! empty($refundLog?->meta['note']))
                                    <span class="text-ink-600">Catatan: <strong class="text-forest-900">{{ $refundLog->meta['note'] }}</strong></span>
                                @endif
                                @if(! empty($refundLog?->meta['ref']))
                                    <span class="rounded bg-cream-100 px-2 py-0.5 font-mono font-bold text-forest-900">{{ $refundLog->meta['ref'] }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                @if(! empty($refundLog?->meta['proof_path']))
                                    <a href="{{ route('admin.payments.refund-proof', $p) }}" class="inline-flex items-center gap-1 font-bold text-forest-700 hover:underline">
                                        <x-icon name="download" class="size-3.5"/>Unduh bukti refund
                                    </a>
                                @endif
                                <span class="font-medium text-ink-600">
                                    {{ ($refundLog?->created_at ?? $p->updated_at)->format('d/m/Y H:i') }}
                                </span>
                            </div>
                        </div>
                    @endif
                </article>
            @empty
                <x-empty-state icon="rotate-ccw" title="Tidak ada data refund" text="Pembayaran yang perlu tinjauan refund atau sudah direfund akan tampil di sini."/>
            @endforelse
        </div>
        <div class="mt-4">{{ $refunds->links() }}</div>
    @endif
</x-layouts.admin>
