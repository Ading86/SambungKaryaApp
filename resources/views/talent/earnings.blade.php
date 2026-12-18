<x-layouts.public title="Penghasilan">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <div class="border-b border-line pb-5">
            <h1 class="text-3xl font-extrabold text-forest-900 sm:text-4xl">Penghasilan</h1>
            <p class="mt-1 text-sm text-ink-600">Ringkasan dana bersih yang sudah Anda terima dan antrean pencairan ke rekening.</p>
        </div>

        <dl class="card mt-6 grid divide-y divide-line sm:grid-cols-2 sm:divide-x sm:divide-y-0">
            <div class="p-5 sm:p-6">
                <dt class="text-xs font-bold uppercase tracking-wider text-ink-600">Sudah diterima</dt>
                <dd class="mt-1.5 text-3xl font-extrabold text-forest-700 tabular-nums">{{ rupiah($totals['received']) }}</dd>
            </div>
            <div class="p-5 sm:p-6">
                <dt class="text-xs font-bold uppercase tracking-wider text-ink-600">Menunggu pencairan</dt>
                <dd class="mt-1.5 text-3xl font-extrabold text-forest-900 tabular-nums">{{ rupiah($totals['pending']) }}</dd>
            </div>
        </dl>

        <section class="mt-8">
            <h2 class="text-xl font-extrabold text-forest-900">Riwayat pembayaran masuk</h2>
            <div class="mt-3 space-y-3">
                @forelse($payouts as $p)
                    <div class="card flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-forest-900">{{ $p->collaboration->project->title }}</p>
                            <p class="text-xs text-ink-600">{{ $p->created_at->translatedFormat('j M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-extrabold text-forest-900 tabular-nums">{{ rupiah($p->amount) }}</p>
                            <x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="wallet" title="Belum ada pembayaran masuk" text="Dana masuk setelah UMKM mengonfirmasi hasil kerja Anda."/>
                @endforelse
                {{ $payouts->links() }}
            </div>
        </section>

        <section class="mt-8">
            <h2 class="text-xl font-extrabold text-forest-900">Rekening / e-wallet pencairan</h2>
            <p class="mt-1 text-sm text-ink-600">Nomor disimpan terenkripsi dan hanya menampilkan 4 digit terakhir.</p>
            <ul class="mt-3 space-y-2">
                @foreach($accounts as $a)
                    <li class="card flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-bold text-forest-900">{{ $a->provider }} · {{ $a->masked_number }} @if($a->is_default)<x-status-pill tone="success" label="Utama" class="ml-1"/>@endif</p>
                            <p class="text-sm text-ink-600">{{ $a->account_name }}</p>
                        </div>
                        <div class="flex gap-2">
                            @unless($a->is_default)
                                <form method="POST" action="{{ route('talent.earnings.accounts.default', $a) }}">@csrf<button type="submit" class="btn btn-outline btn-sm">Jadikan utama</button></form>
                            @endunless
                            <x-confirm-form :action="route('talent.earnings.accounts.destroy', $a)" method="DELETE" label="Hapus" variant="danger" title="Hapus rekening ini?" confirm="Ya, hapus"/>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if($accounts->count() < 3)
                <form method="POST" action="{{ route('talent.earnings.accounts.store') }}" class="card mt-4 grid gap-4 p-5 sm:grid-cols-3">
                    @csrf
                    <x-select-field name="provider" label="Bank / e-wallet" :options="array_combine($providers, $providers)" required/>
                    <x-field name="account_name" label="Nama pemilik" required value="{{ old('account_name') }}"/>
                    <x-field name="account_number" label="Nomor" required inputmode="numeric" value="{{ old('account_number') }}"/>
                    <div class="sm:col-span-3"><x-button type="submit" icon="plus" size="sm">Simpan rekening</x-button></div>
                </form>
            @endif
        </section>
    </div>
</x-layouts.public>
