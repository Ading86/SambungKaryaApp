@php
    $steps = ['awaiting_payment' => 'Menunggu pembayaran', 'active' => 'Dikerjakan', 'submitted' => 'Hasil dikirim', 'completed' => 'Selesai'];
    $order = array_keys($steps);
    $cur = $c->status->value === 'revision_requested' ? 'active' : $c->status->value;
    $idx = array_search($cur, $order);
@endphp
<x-layouts.public :title="$c->project->title">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <a href="{{ route('talent.jobs') }}" class="link-arrow !min-h-0 !no-underline"><x-icon name="arrow-left" class="size-4"/>Pekerjaan saya</a>
        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-forest-900 sm:text-3xl">{{ $c->project->title }}</h1>
                <p class="mt-1 text-sm text-ink-600">{{ $c->project->umkmProfile->business_name }} · batas pengerjaan {{ $c->project->deadline?->translatedFormat('j M Y') }}</p>
            </div>
            <x-status-pill :tone="status_tone($c->status->value)" :label="$c->status->label()"/>
        </div>

        <ol class="card mt-6 grid grid-cols-2 gap-4 p-5 sm:grid-cols-4" aria-label="Tahapan pekerjaan">
            @foreach($steps as $k => $t)
                @php $i = array_search($k, $order); @endphp
                <li class="flex flex-col items-center gap-1.5 text-center text-xs font-bold sm:text-sm" @if($i === $idx) aria-current="step" @endif>
                    <span @class(['inline-flex size-9 items-center justify-center rounded-full border-2', 'border-forest-700 bg-forest-700 text-white' => $c->status->value !== 'cancelled' && $i <= $idx, 'border-line bg-white text-ink-600' => $c->status->value === 'cancelled' || $i > $idx])>
                        <x-icon :name="$i < $idx ? 'check' : 'circle'" class="size-4"/>
                    </span>
                    <span>{{ $t }}</span>
                </li>
            @endforeach
        </ol>
        @if($c->status->value === 'cancelled')
            <p class="mt-4 rounded-xl bg-danger-soft p-4 text-sm font-semibold text-danger">Kolaborasi ini dibatalkan. Jika ada pengembalian dana oleh admin, slot pekerjaan dilepas.</p>
        @elseif($c->isOverdue())
            <div class="mt-4 rounded-xl border border-danger/25 bg-danger-soft p-4 text-sm">
                <p class="flex items-center gap-2 font-extrabold text-danger"><x-icon name="triangle-alert" class="size-4"/>Batas pengerjaan lewat {{ $c->overdueDays() }} hari</p>
                <p class="mt-1 text-forest-900">Segera kirimkan hasil kerja atau revisi Anda. Jika melewati tenggat tanpa penyelesaian, UMKM dapat mengajukan pembatalan dan refund dana melalui admin.</p>
            </div>
        @endif

        <div class="mt-6 grid gap-6 md:grid-cols-[1fr_290px]">
            <div class="space-y-6">
                @if($c->status->value === 'revision_requested')
                    <section class="rounded-xl border border-accent-400/40 bg-cream-100 p-5">
                        <h2 class="flex items-center gap-2 text-lg font-extrabold text-accent-700"><x-icon name="refresh-cw" class="size-5"/>Permintaan revisi ({{ $c->revision_count }} dari {{ $maxRevisions }})</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-forest-900">{{ $c->revision_note }}</p>
                    </section>
                @endif
                @if($c->status->value === 'awaiting_payment')
                    <p class="rounded-xl border border-mint-100 bg-mint-50 p-5 text-sm font-semibold text-forest-900">Menunggu UMKM menyelesaikan pembayaran. Anda bisa mulai mengirim hasil kerja setelah pembayaran dikonfirmasi.</p>
                @endif
                @can('submit', $c)
                    <section class="card p-6">
                        <h2 class="text-xl font-extrabold text-forest-900">{{ $c->status->value === 'revision_requested' ? 'Kirim hasil revisi' : 'Kirim hasil kerja' }}</h2>
                        <form method="POST" action="{{ route('talent.jobs.submit', $c) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label class="field-label" for="file">Unggah berkas hasil</label>
                                <input id="file" type="file" name="file" class="field !p-2 file:mr-3 file:rounded-full file:border-0 file:bg-mint-100 file:px-4 file:py-2 file:font-bold file:text-forest-700">
                                <p class="field-hint">ZIP, PDF, gambar, atau video. Maksimal 50 MB.</p>
                                @error('file')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <x-field name="link_url" label="Atau tautan hasil kerja" type="url" placeholder="https://drive.google.com/..." value="{{ old('link_url') }}"/>
                            <div>
                                <label class="field-label" for="note">Catatan untuk UMKM</label>
                                <textarea id="note" name="note" rows="3" class="field" placeholder="Jelaskan ringkas hasil yang Anda kirim...">{{ old('note') }}</textarea>
                            </div>
                            <x-button type="submit">Kirim Hasil Kerja</x-button>
                        </form>
                    </section>
                @endcan
                @if($c->submissions->isNotEmpty())
                    <section class="card p-6">
                        <h2 class="text-lg font-extrabold text-forest-900">Riwayat pengiriman</h2>
                        <ul class="mt-3 divide-y divide-line">
                            @foreach($c->submissions->reverse() as $s)
                                <li class="py-3.5 text-sm">
                                    <p class="font-bold text-forest-900">Pengiriman ke-{{ $s->round }} · {{ $s->created_at->translatedFormat('j M Y H:i') }}</p>
                                    @if($s->note)<p class="mt-1 text-ink-600">{{ $s->note }}</p>@endif
                                    <div class="mt-2 flex flex-wrap gap-4">
                                        @if($s->link_url)<a href="{{ $s->link_url }}" target="_blank" rel="noopener nofollow" class="font-semibold text-forest-700 underline">Buka tautan</a>@endif
                                        @if($s->file_path)<a href="{{ route('submissions.download', $s) }}" class="font-semibold text-forest-700 underline">Unduh berkas</a>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                @if($c->review)
                    <section class="card p-6">
                        <h2 class="text-lg font-extrabold text-forest-900">Ulasan dari UMKM</h2>
                        <p class="mt-1 inline-flex items-center gap-1 font-bold text-accent-700"><x-icon name="star" class="size-4"/>{{ $c->review->rating }}/5</p>
                        <p class="mt-1 text-sm text-forest-900">{{ $c->review->body }}</p>
                    </section>
                @endif
            </div>
            <aside class="space-y-4">
                <div class="card p-5">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-600">Anggaran proyek</dt><dd class="font-bold tabular-nums">{{ rupiah($c->amount) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-600">Potongan platform</dt><dd class="font-bold tabular-nums">-{{ rupiah($c->platform_fee) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-2.5"><dt class="font-bold">Kamu terima</dt><dd class="font-extrabold text-forest-700 tabular-nums">{{ rupiah($c->talent_net) }}</dd></div>
                    </dl>
                    @if($c->payout)
                        <div class="mt-3 border-t border-line pt-3">
                            <x-status-pill :tone="status_tone($c->payout->status->value)" :label="'Pencairan: '.$c->payout->status->label()"/>
                        </div>
                    @endif
                </div>
                @can('report', $c)
                    <div class="card p-5">
                        <h3 class="text-base font-extrabold text-forest-900">Ada kendala kolaborasi?</h3>
                        <form method="POST" action="{{ route('collaborations.report', $c) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <label for="rep-reason" class="sr-only">Judul masalah</label>
                            <input id="rep-reason" name="reason" required maxlength="120" class="field text-sm" placeholder="Judul masalah">
                            <label for="rep-detail" class="sr-only">Detail masalah</label>
                            <textarea id="rep-detail" name="detail" rows="2" class="field text-sm" placeholder="Ceritakan singkat kendala Anda"></textarea>
                            <button type="submit" class="btn btn-outline btn-sm w-full">Laporkan Masalah</button>
                        </form>
                    </div>
                @endcan
            </aside>
        </div>
    </div>
</x-layouts.public>
