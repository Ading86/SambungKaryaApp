@php
    $steps = ['awaiting_payment' => 'Bayar', 'active' => 'Dikerjakan', 'submitted' => 'Hasil dikirim', 'completed' => 'Selesai'];
    $order = array_keys($steps); $cur = $c->status->value === 'revision_requested' ? 'active' : $c->status->value; $idx = array_search($cur, $order);
    $t = $c->talentProfile;
    $hasOpenReport = $c->issueReports->whereIn('status', ['open', 'reviewing'])->isNotEmpty();
    $isOverdue = $c->isOverdue();
    $overdueDays = $c->overdueDays();
    $defaultReason = $isOverdue
        ? ($c->submissions->isEmpty() ? 'Talenta belum mengirim hasil hingga lewat batas pengerjaan' : 'Revisi belum diselesaikan hingga lewat batas pengerjaan')
        : 'Hasil tidak sesuai brief atau talenta tidak merespons';
@endphp
<x-layouts.umkm :title="$t->display_name">
    <a href="{{ route('umkm.collaborations.index') }}" class="link-arrow !no-underline"><x-icon name="arrow-left" class="size-4"/>Semua kolaborasi</a>
    <div class="mt-3 flex flex-wrap items-center gap-4"><x-avatar :user="$t->user" :name="$t->display_name" size="size-16" class="text-xl"/>
        <div class="min-w-0 flex-1"><h1 class="text-3xl">{{ $t->display_name }}</h1><p class="text-ink-600">{{ $c->project->title }}</p></div><x-status-pill :tone="status_tone($c->status->value)" :label="$c->status->label()"/></div>

    <ol class="card mt-6 grid grid-cols-2 gap-3 p-5 sm:grid-cols-4 sm:gap-2" aria-label="Progres">@foreach($steps as $k => $l)@php $i = array_search($k, $order); @endphp
        <li class="flex flex-col items-center gap-1.5 text-center text-xs font-bold sm:text-sm" @if($i === $idx) aria-current="step" @endif><span @class(['inline-flex size-9 items-center justify-center rounded-full border-2', 'border-forest-700 bg-forest-700 text-white' => $c->status->value !== 'cancelled' && $i <= $idx, 'border-line bg-white text-ink-600' => $c->status->value === 'cancelled' || $i > $idx])><x-icon :name="$i < $idx ? 'check' : 'circle'" class="size-4"/></span>{{ $l }}</li>@endforeach</ol>

    <div class="mt-6 grid gap-6 md:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            @can('pay', $c)<section class="rounded-2xl border border-accent-400/40 bg-cream-100 p-5"><h2 class="text-lg font-extrabold text-accent-700">Menunggu pembayaran</h2><p class="mt-1 text-sm text-forest-900">Bayar {{ rupiah($c->amount) }} sebelum {{ $c->payment_due_at?->translatedFormat('j M Y H:i') }}. Tanpa biaya tambahan. Dana ditahan aman sampai Anda menerima hasil.</p>
                <x-button :href="route('umkm.payments.checkout', $c)" class="mt-3" icon="wallet" arrow>Bayar sekarang</x-button></section>@endcan

            @if($c->status->value === 'cancelled')
                <section class="rounded-2xl border border-danger/25 bg-danger-soft p-5 text-sm">
                    <p class="font-extrabold text-danger">Kolaborasi dibatalkan</p>
                    <p class="mt-1 text-forest-900">
                        @if($c->payment?->status->value === 'refunded')
                            Pembayaran {{ rupiah($c->payment->gross_amount) }} telah ditandai refund oleh admin. Slot talenta ini dilepas dari proyek Anda.
                        @else
                            Kolaborasi ini telah dibatalkan.
                        @endif
                    </p>
                </section>
            @endif

            @if($hasOpenReport)
                <section class="rounded-2xl border border-accent-400/40 bg-cream-100 p-5 text-sm">
                    <p class="flex items-center gap-2 font-extrabold text-accent-700"><x-icon name="shield-check" class="size-4"/>Laporan / pengajuan refund sedang ditinjau admin</p>
                    <p class="mt-1 leading-relaxed text-forest-900">Dana {{ rupiah($c->amount) }} ditahan aman dan tidak akan dicairkan ke talenta sampai Super Admin mengambil keputusan.</p>
                </section>
            @elseif($isOverdue)
                <section class="rounded-2xl border border-danger/25 bg-danger-soft p-5" x-data="{ openRefund: false }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="flex items-center gap-2 text-lg font-extrabold text-danger">
                                <x-icon name="triangle-alert" class="size-5 shrink-0"/>Batas pengerjaan lewat {{ $overdueDays }} hari
                            </h2>
                            <p class="mt-1 text-sm leading-relaxed text-forest-900">
                                Tenggat jatuh pada <strong>{{ $c->project->deadline?->translatedFormat('j M Y') }}</strong>, namun pekerjaan belum diselesaikan. Dana Anda masih ditahan aman oleh platform.
                            </p>
                        </div>
                        <button type="button" @click="openRefund = !openRefund" class="btn btn-danger btn-sm">Ajukan Refund Dana</button>
                    </div>
                    <form x-show="openRefund" x-cloak method="POST" action="{{ route('collaborations.report', $c) }}" class="mt-4 space-y-3 border-t border-danger/20 pt-4">
                        @csrf
                        <div>
                            <label for="overdue-reason" class="field-label !text-xs">Alasan pengajuan refund</label>
                            <input id="overdue-reason" name="reason" required maxlength="120" value="{{ $defaultReason }}" class="field !bg-white !text-sm">
                        </div>
                        <div>
                            <label for="overdue-detail" class="field-label !text-xs">Catatan tambahan untuk admin</label>
                            <textarea id="overdue-detail" name="detail" rows="2" class="field !bg-white !text-sm" placeholder="Contoh: Sudah melewati deadline dan talenta tidak merespons / hasil masih setengah jadi."></textarea>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-danger btn-sm">Kirim Pengajuan Refund</button>
                            <button type="button" @click="openRefund = false" class="btn btn-outline btn-sm !bg-white">Tutup</button>
                        </div>
                    </form>
                </section>
            @endif

            @if($c->status->value === 'revision_requested')<p class="rounded-2xl bg-mint-50 p-5 text-sm font-medium">Menunggu revisi dari talenta ({{ $c->revision_count }} dari {{ $maxRevisions }} revisi dipakai).</p>@endif

            <section class="card p-6"><h2 class="text-lg">Hasil kerja</h2>
                @forelse($c->submissions->reverse() as $s)
                    <div class="mt-3 rounded-2xl bg-cream-50 p-4 text-sm"><p class="font-bold">Pengiriman ke-{{ $s->round }} · {{ $s->created_at->translatedFormat('j M Y H:i') }}</p>
                        @if($s->note)<p class="mt-1 whitespace-pre-line text-ink-600">{{ $s->note }}</p>@endif
                        <p class="mt-2 flex flex-wrap gap-4">@if($s->link_url)<a href="{{ $s->link_url }}" target="_blank" rel="noopener nofollow" class="inline-flex min-h-[44px] items-center gap-1 font-semibold text-forest-700 underline"><x-icon name="external-link" class="size-4"/>Buka tautan</a>@endif
                            @if($s->file_path)<a href="{{ route('submissions.download', $s) }}" class="inline-flex min-h-[44px] items-center gap-1 font-semibold text-forest-700 underline"><x-icon name="download" class="size-4"/>Unduh berkas</a>@endif</p></div>
                @empty<p class="mt-2 text-ink-600">Belum ada hasil dikirim.</p>@endforelse
                @can('decide', $c)
                    <div class="mt-5 flex flex-wrap gap-2" x-data="{ rev: false }">
                        <x-confirm-form :action="route('umkm.collaborations.complete', $c)" label="Terima hasil kerja" trigger="primary" icon="circle-check" title="Terima hasil kerja ini?" :text="'Dana '.rupiah($c->talent_net).' akan dicairkan ke talenta. Tindakan ini tidak bisa dibatalkan.'" confirm="Ya, terima hasil"/>
                        @if($c->revision_count < $maxRevisions)<button type="button" class="btn btn-outline btn-sm" @click="rev = !rev"><x-icon name="refresh-cw" class="size-4"/>Minta revisi ({{ $maxRevisions - $c->revision_count }} tersisa)</button>@endif
                        <form x-show="rev" x-cloak method="POST" action="{{ route('umkm.collaborations.revision', $c) }}" class="mt-2 w-full space-y-2">@csrf
                            <label for="note" class="field-label">Apa yang perlu diperbaiki?</label><textarea id="note" name="note" rows="3" required minlength="10" class="field" placeholder="Contoh: Warna logo terlalu gelap, tolong lebih cerah.">{{ old('note') }}</textarea>@error('note')<p class="field-error">{{ $message }}</p>@enderror
                            <x-button type="submit" size="sm">Kirim permintaan revisi</x-button></form>
                    </div>
                    @if($c->auto_confirm_at)<p class="mt-3 text-xs text-ink-600">Jika tidak ada respons, hasil dikonfirmasi otomatis pada {{ $c->auto_confirm_at->translatedFormat('j M Y') }}.</p>@endif
                @endcan
            </section>

            @can('review', $c)
                <section class="card p-6" x-data="{ r: {{ (int) old('rating', 0) }}, hover: 0 }"><h2 class="text-lg">Beri ulasan untuk {{ $t->display_name }}</h2>
                    <form method="POST" action="{{ route('umkm.collaborations.review', $c) }}" class="mt-3 space-y-3">@csrf
                        <div class="flex flex-wrap items-center gap-1" role="radiogroup" aria-label="Rating" @mouseleave="hover = 0">
                            @for($i = 1; $i <= 5; $i++)
                                <label class="inline-flex size-11 cursor-pointer items-center justify-center rounded-full hover:bg-mint-100" @mouseenter="hover = {{ $i }}" @click="r = {{ $i }}" aria-label="{{ $i }} bintang">
                                    <input type="radio" name="rating" value="{{ $i }}" x-model.number="r" class="sr-only" required>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="size-7 shrink-0" :fill="(hover || r) >= {{ $i }} ? 'currentColor' : 'none'" :class="(hover || r) >= {{ $i }} ? 'fill-accent-500 text-accent-500' : 'text-ink-400'">
                                        <path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.12 2.12 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.12 2.12 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.12 2.12 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.12 2.12 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.12 2.12 0 0 0 1.597-1.16z"/>
                                    </svg>
                                </label>
                            @endfor
                            <span class="ml-2 text-sm font-bold text-ink-600" x-text="r ? r + ' / 5 bintang' : 'Pilih 1–5 bintang'"></span>
                        </div>
                        @error('rating')<p class="field-error">{{ $message }}</p>@enderror
                        <textarea name="body" rows="3" maxlength="500" class="field" placeholder="Ceritakan pengalaman singkat Anda (opsional)">{{ old('body') }}</textarea><x-button type="submit" size="sm">Kirim ulasan</x-button></form></section>
            @elseif($c->review)<section class="card p-6"><h2 class="text-lg">Ulasan Anda</h2><p class="mt-1 font-bold text-accent-700">{{ $c->review->rating }}/5</p><p>{{ $c->review->body }}</p></section>@endif
        </div>
        <aside class="space-y-4">
            <div class="card p-5"><dl class="space-y-2 text-sm"><div class="flex justify-between"><dt class="text-ink-600">Anggaran</dt><dd class="font-extrabold">{{ rupiah($c->amount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-600">Revisi dipakai</dt><dd class="font-bold">{{ $c->revision_count }}/{{ $maxRevisions }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-600">Batas pengerjaan</dt><dd class="font-bold {{ $isOverdue ? 'text-danger' : '' }}">{{ $c->project->deadline?->translatedFormat('j M Y') }}</dd></div></dl>
                <x-button :href="route('talent.public', $t->username)" variant="outline" size="sm" class="mt-3 w-full">Lihat profil talenta</x-button></div>
            @if($c->payment && $c->payment->status->value === 'paid')<x-button :href="route('umkm.payments.invoice', $c->payment)" variant="outline" size="sm" class="w-full" icon="file-text">Lihat invoice</x-button>@endif
            @if($c->issueReports->isNotEmpty())<div class="rounded-2xl border border-line bg-cream-100 p-4 text-sm space-y-2"><p class="font-bold text-accent-700">Riwayat laporan / refund</p>@foreach($c->issueReports as $r)<div class="rounded-lg bg-white p-2.5 text-xs"><p class="font-bold text-forest-900">{{ $r->reason }}</p><p class="mt-0.5 text-ink-600">Status: <span class="font-semibold text-forest-900">{{ ['open' => 'Menunggu admin', 'reviewing' => 'Ditinjau', 'resolved' => 'Selesai'][$r->status] ?? $r->status }}</span></p>@if($r->resolution_note)<p class="mt-1 text-forest-700">Catatan: {{ $r->resolution_note }}</p>@endif</div>@endforeach</div>@endif
            @can('report', $c)
                <div class="card p-5" x-data="{ reason: '' }">
                    <h3 class="text-base font-extrabold">Kendala / Ajukan Refund</h3>
                    <p class="mt-1 text-xs text-ink-600">Jika talenta tidak mengerjakan serius atau lewat batas waktu, ajukan ke admin untuk peninjauan atau refund dana.</p>
                    <form method="POST" action="{{ route('collaborations.report', $c) }}" class="mt-3 space-y-2.5">@csrf
                        <div>
                            <label for="preset-reason" class="sr-only">Pilih alasan cepat</label>
                            <select id="preset-reason" @change="if($event.target.value) reason = $event.target.value" class="field !py-2 !text-xs">
                                <option value="">Pilih contoh kendala (opsional)...</option>
                                <option value="Talenta belum mengirim hasil hingga lewat batas pengerjaan">Belum ada hasil lewat deadline</option>
                                <option value="Hasil setengah-setengah / tidak sesuai brief proyek">Hasil tidak sesuai brief</option>
                                <option value="Talenta sulit dihubungi / tidak merespons revisi">Talenta tidak merespons</option>
                            </select>
                        </div>
                        <input name="reason" x-model="reason" required maxlength="120" class="field !text-sm" placeholder="Judul masalah atau permohonan refund">
                        <textarea name="detail" rows="3" class="field !text-sm" placeholder="Jelaskan kronologi singkat agar admin mudah memverifikasi"></textarea>
                        <button class="btn btn-outline btn-sm w-full">Kirim ke Admin</button>
                    </form>
                </div>
            @endcan
        </aside>
    </div>
</x-layouts.umkm>
