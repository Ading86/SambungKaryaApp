@props([
    'user',
    'label' => 'Tolak',
    'buttonClass' => 'inline-flex min-h-[40px] items-center rounded-lg border border-line bg-white px-4 text-xs font-bold text-forest-900 transition hover:bg-danger-soft hover:text-danger',
])
@php
    $presets = [
        'Lokasi koordinat Google Maps dan alamat usaha tidak sinkron',
        'Alamat usaha kurang lengkap atau belum jelas',
        'Nomor telepon / WhatsApp tidak dapat dihubungi',
        'Data profil atau deskripsi usaha belum lengkap',
    ];
    $uid = 'rej-'.$user->id.'-'.substr(md5(uniqid('', true)), 0, 5);
@endphp
<span x-data="{ open: false, reason: '' }" class="inline-block">
    <button type="button" @click="open = true" class="{{ $buttonClass }}">{{ $label }}</button>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="{{ $uid }}">
            <div class="absolute inset-0 bg-forest-900/50" @click="open = false"></div>
            <div x-show="open" x-transition x-trap.noscroll="open" @keydown.escape.window="open = false" class="card relative w-full max-w-lg p-6">
                <h2 id="{{ $uid }}" class="text-xl font-extrabold text-forest-900">Tolak Verifikasi {{ $user->displayName() }}</h2>
                <p class="mt-1 text-sm text-ink-600">Pilih atau tulis alasan penolakan agar pemilik akun tahu bagian mana yang harus diperbaiki.</p>

                <form method="POST" action="{{ route('admin.users.reject', $user) }}" class="mt-4 space-y-3">@csrf
                    <div class="space-y-1.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-600">Alasan cepat</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($presets as $preset)
                                <button type="button" @click="reason = @js($preset)" class="rounded-lg border border-line bg-cream-50 px-2.5 py-1.5 text-left text-xs font-semibold text-forest-900 transition hover:border-forest-700/40 hover:bg-mint-50">
                                    {{ $preset }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="{{ $uid }}-ta" class="field-label !text-xs">Alasan penolakan (tampil di akun pengguna) <span class="text-accent-700" aria-hidden="true">*</span></label>
                        <textarea id="{{ $uid }}-ta" name="reason" x-model="reason" rows="3" required minlength="5" maxlength="500" class="field text-sm" placeholder="Contoh: Lokasi koordinat Google Maps masih di luar alamat usaha yang ditulis. Mohon sesuaikan titik Maps lalu simpan ulang."></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="open = false" class="btn btn-outline btn-sm">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm">Tolak &amp; Kirim Alasan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</span>
