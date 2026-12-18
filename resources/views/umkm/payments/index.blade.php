<x-layouts.umkm title="Pembayaran">
    <h1 class="text-3xl sm:text-4xl">Pembayaran</h1>
    @if($toPay->isNotEmpty())
        <section class="mt-6"><h2 class="text-xl">Menunggu pembayaran</h2><div class="mt-3 space-y-3">@foreach($toPay as $c)
            <div class="card flex flex-wrap items-center justify-between gap-3 p-5"><div class="min-w-0"><p class="truncate font-bold">{{ $c->talentProfile->display_name }} · {{ $c->project->title }}</p><p class="text-sm text-ink-600">Bayar sebelum {{ $c->payment_due_at?->translatedFormat('j M Y H:i') }}</p></div>
                <div class="flex items-center gap-3"><span class="text-xl font-extrabold">{{ rupiah($c->amount) }}</span><x-button :href="route('umkm.payments.checkout', $c)" size="sm" icon="wallet">Bayar</x-button></div></div>@endforeach</div></section>
    @endif
    <section class="mt-8"><h2 class="text-xl">Riwayat transaksi</h2><div class="mt-3 space-y-3">
        @forelse($payments as $p)
            <div class="card flex flex-wrap items-center justify-between gap-3 p-4"><div class="min-w-0"><p class="truncate font-bold">{{ $p->collaboration->project->title }}</p><p class="text-sm text-ink-600">{{ $p->invoice_no }} · {{ $p->created_at->translatedFormat('j M Y') }}</p></div>
                <div class="flex items-center gap-3 text-right"><div><p class="font-extrabold">{{ rupiah($p->gross_amount) }}</p><x-status-pill :tone="status_tone($p->status->value)" :label="$p->status->label()"/></div>
                    @if($p->status->value === 'paid')<x-button :href="route('umkm.payments.invoice', $p)" variant="outline" size="sm" icon="file-text">Invoice</x-button>@endif</div></div>
        @empty<x-empty-state icon="wallet" title="Belum ada transaksi" text="Riwayat pembayaran muncul setelah Anda memilih dan membayar talenta."/>@endforelse{{ $payments->links() }}</div></section>
</x-layouts.umkm>
