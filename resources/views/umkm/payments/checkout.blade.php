<x-layouts.umkm title="Bayar">
    <div class="mx-auto max-w-lg" x-data="pay()">
        <h1 class="text-3xl">Pembayaran</h1>
        <div class="card mt-5 p-6"><p class="text-sm text-ink-600">{{ $c->talentProfile->display_name }} · {{ $c->project->title }}</p>
            <p class="mt-2 text-4xl font-extrabold">{{ rupiah($payment->gross_amount) }}</p><p class="mt-1 text-sm text-ink-600">Tanpa biaya tambahan. Dana ditahan aman sampai Anda menerima hasil kerja.</p>
            <x-button type="button" class="mt-5 w-full" icon="lock" @click="start()" x-bind:disabled="busy"><span x-text="busy ? 'Memeriksa pembayaran…' : 'Pilih cara bayar'"></span></x-button>
            <p x-show="msg" x-cloak class="mt-3 rounded-xl bg-mint-50 p-3 text-sm font-semibold" x-text="msg" role="status"></p>
            @if($canSimulate)<form method="POST" action="{{ route('umkm.payments.simulate', $payment) }}" class="mt-4 border-t border-line pt-4">@csrf<p class="mb-2 text-xs text-ink-600">Khusus lokal: simulasikan notifikasi Midtrans bila webhook belum tersambung.</p><button class="btn btn-outline btn-sm w-full">Simulasikan pembayaran berhasil</button></form>@endif</div>
    </div>
    <script src="{{ $production ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $clientKey }}"></script>
    <script>
        function pay() {
            return {
                busy: false, msg: '',
                start() {
                    if (!window.snap) { this.msg = 'Layar pembayaran belum siap. Muat ulang halaman.'; return; }
                    window.snap.pay(@js($payment->snap_token), {
                        onSuccess: () => this.poll(), onPending: () => this.poll(),
                        onError: () => { this.msg = 'Pembayaran gagal. Silakan coba lagi.'; },
                        onClose: () => { this.msg = 'Anda menutup layar pembayaran. Pembayaran belum selesai.'; },
                    });
                },
                // Redirect browser bukan bukti bayar: status hanya dari database (diisi webhook).
                async poll(n = 0) {
                    this.busy = true; this.msg = 'Menunggu konfirmasi dari Midtrans…';
                    try {
                        const r = await (await fetch(@js(route('umkm.payments.status', $c)), { headers: { Accept: 'application/json' } })).json();
                        if (r.paid) { window.location = @js(route('umkm.collaborations.show', $c)); return; }
                    } catch (e) {}
                    if (n < 20) setTimeout(() => this.poll(n + 1), 3000);
                    else { this.busy = false; this.msg = 'Konfirmasi belum masuk. Status akan diperbarui otomatis; cek menu Pembayaran beberapa saat lagi.'; }
                },
            };
        }
    </script>
</x-layouts.umkm>
