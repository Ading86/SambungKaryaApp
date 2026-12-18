<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Invoice {{ $p->invoice_no }}</title>@vite(['resources/css/app.css'])
<style>@media print { .no-print { display: none !important; } body { background: #fff; } }</style></head>
<body><main class="mx-auto my-8 max-w-2xl px-4">
    <div class="no-print mb-4 flex justify-between"><a href="{{ route('umkm.payments.index') }}" class="link-arrow">Kembali</a><button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / simpan PDF</button></div>
    <div class="card p-8">
        <div class="flex justify-between"><x-logo/><div class="text-right"><p class="text-sm text-ink-600">Invoice</p><p class="font-extrabold">{{ $p->invoice_no }}</p><p class="text-sm">{{ $p->paid_at?->translatedFormat('j F Y') }}</p></div></div>
        <hr class="my-6 border-line">
        <p class="text-sm text-ink-600">Dibayar oleh</p><p class="font-bold">{{ $p->collaboration->project->umkmProfile->business_name }}</p>
        <table class="mt-6 w-full text-sm"><thead><tr class="border-b border-line text-left text-ink-600"><th class="py-2">Keterangan</th><th class="py-2 text-right">Jumlah</th></tr></thead>
            <tbody><tr class="border-b border-line"><td class="py-3">{{ $p->collaboration->project->title }}<br><span class="text-ink-600">Talenta: {{ $p->collaboration->talentProfile->display_name }}</span></td><td class="py-3 text-right">{{ rupiah($p->gross_amount) }}</td></tr></tbody>
            <tfoot><tr><td class="py-3 font-extrabold">Total dibayar</td><td class="py-3 text-right text-lg font-extrabold">{{ rupiah($p->gross_amount) }}</td></tr></tfoot></table>
        <p class="mt-4 text-xs text-ink-600">Metode: {{ $p->payment_type ?? '-' }} · Ref: {{ $p->order_id }}. Tanpa biaya tambahan untuk pembeli jasa.</p>
    </div></main></body></html>
