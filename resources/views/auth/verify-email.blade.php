@php
    $expiresIn = (int) ($otpStatus['expires_in'] ?? 0);
    $resendIn = (int) ($otpStatus['resend_available_in'] ?? 0);
    $attempts = (int) ($otpStatus['attempts'] ?? 0);
    $maxAttempts = (int) ($otpStatus['max_attempts'] ?? 5);
    $remainingAttempts = (int) ($otpStatus['remaining_attempts'] ?? $maxAttempts);
    $isLocked = (bool) ($otpStatus['is_locked'] ?? false);
@endphp

<x-layouts.auth
    title="Verifikasi Email OTP"
    heading="Masukkan Kode OTP"
    subtitle="Kami telah mengirim kode verifikasi 6 digit ke alamat email Anda."
>
    {{-- Alamat email tujuan --}}
    <div class="mb-5 flex items-center gap-3 rounded-2xl border border-mint-100 bg-mint-50/80 px-4 py-3">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-forest-700 shadow-sm">
            <x-icon name="mail" class="size-5"/>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold text-ink-600">Kode dikirim ke email</p>
            <p class="truncate text-sm font-extrabold text-forest-900">{{ $email }}</p>
        </div>
    </div>

    {{-- Status sukses kirim ulang --}}
    @if(session('status') === 'otp-sent')
        <div class="mb-4 flex items-start gap-2.5 rounded-2xl border border-forest-700/20 bg-mint-100 px-4 py-3 text-sm font-semibold text-forest-700" role="status">
            <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0"/>
            <span>Kode OTP 6 digit baru sudah dikirim. Periksa kotak masuk atau folder spam Anda.</span>
        </div>
    @endif

    @if($isLocked)
        <div class="mb-4 flex items-start gap-2.5 rounded-2xl border border-danger/20 bg-danger-soft px-4 py-3 text-sm font-semibold text-danger" role="alert">
            <x-icon name="shield-alert" class="mt-0.5 size-4 shrink-0"/>
            <span>Batas maksimal {{ $maxAttempts }} kali percobaan tercapai. Silakan kirim ulang kode OTP baru.</span>
        </div>
    @endif

    <div
        x-data="{
            digits: ['', '', '', '', '', ''],
            expiresIn: {{ $expiresIn }},
            resendIn: {{ $resendIn }},
            submitting: false,
            init() {
                const tick = setInterval(() => {
                    if (this.expiresIn > 0) this.expiresIn--;
                    if (this.resendIn > 0) this.resendIn--;
                }, 1000);
                this.$cleanup = () => clearInterval(tick);
            },
            get code() { return this.digits.join(''); },
            get isComplete() { return /^\d{6}$/.test(this.code); },
            get formattedExpiry() {
                const m = String(Math.floor(this.expiresIn / 60)).padStart(2, '0');
                const s = String(this.expiresIn % 60).padStart(2, '0');
                return `${m}:${s}`;
            },
            onInput(idx, e) {
                const clean = e.target.value.replace(/\D/g, '');
                if (!clean) { this.digits[idx] = ''; return; }
                if (clean.length > 1) {
                    this.fillFrom(idx, clean);
                    return;
                }
                this.digits[idx] = clean;
                e.target.value = clean;
                if (idx < 5) this.$refs[`d${idx + 1}`]?.focus();
            },
            onKeydown(idx, e) {
                if (e.key === 'Backspace' && !this.digits[idx] && idx > 0) {
                    this.digits[idx - 1] = '';
                    this.$refs[`d${idx - 1}`]?.focus();
                } else if (e.key === 'ArrowLeft' && idx > 0) {
                    e.preventDefault();
                    this.$refs[`d${idx - 1}`]?.focus();
                } else if (e.key === 'ArrowRight' && idx < 5) {
                    e.preventDefault();
                    this.$refs[`d${idx + 1}`]?.focus();
                }
            },
            onPaste(idx, e) {
                const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                if (!text) return;
                e.preventDefault();
                this.fillFrom(idx, text);
            },
            fillFrom(start, str) {
                const chars = str.slice(0, 6).split('');
                const offset = str.length >= 6 ? 0 : start;
                chars.forEach((ch, i) => {
                    if (offset + i < 6) this.digits[offset + i] = ch;
                });
                const next = Math.min(5, offset + chars.length);
                this.$refs[`d${next}`]?.focus();
            }
        }"
        class="space-y-5"
    >
        <form method="POST" action="{{ route('verification.otp.verify') }}" @submit="submitting = true" class="space-y-4">
            @csrf
            <input type="hidden" name="otp" :value="code">

            <div>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <label for="otp-0" class="field-label !mb-0">Kode OTP (6 digit)</label>
                    <span class="inline-flex items-center gap-1 text-xs font-bold tabular-nums"
                          :class="expiresIn > 60 ? 'text-forest-700' : (expiresIn > 0 ? 'text-accent-700' : 'text-danger')">
                        <x-icon name="clock" class="size-3.5"/>
                        <span x-show="expiresIn > 0">Berlaku <span x-text="formattedExpiry"></span></span>
                        <span x-show="expiresIn <= 0" x-cloak>Kode kedaluwarsa</span>
                    </span>
                </div>

                <div class="grid grid-cols-6 gap-2 sm:gap-3">
                    @for($i = 0; $i < 6; $i++)
                        <input
                            id="otp-{{ $i }}"
                            x-ref="d{{ $i }}"
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="6"
                            @if($i === 0) autofocus autocomplete="one-time-code" @else autocomplete="off" @endif
                            x-model="digits[{{ $i }}]"
                            @input="onInput({{ $i }}, $event)"
                            @keydown="onKeydown({{ $i }}, $event)"
                            @paste="onPaste({{ $i }}, $event)"
                            aria-label="Digit OTP ke-{{ $i + 1 }}"
                            class="h-12 w-full rounded-xl border-2 bg-white text-center text-xl font-extrabold text-forest-900 shadow-sm transition focus:border-forest-700 focus:outline-none focus:ring-2 focus:ring-forest-700/20 sm:h-14 sm:text-2xl {{ $errors->has('otp') ? 'border-danger bg-danger-soft/30' : 'border-line' }}"
                        >
                    @endfor
                </div>

                @error('otp')
                    <p class="field-error mt-2 flex items-center gap-1.5">
                        <x-icon name="circle-alert" class="size-4 shrink-0"/>
                        <span>{{ $message }}</span>
                    </p>
                @enderror

                @if($attempts > 0 && ! $isLocked)
                    <p class="mt-2 text-xs font-semibold text-ink-600">
                        Sisa percobaan verifikasi: <span class="font-extrabold text-accent-700">{{ $remainingAttempts }}</span> dari {{ $maxAttempts }} kali.
                    </p>
                @endif
            </div>

            <x-button
                type="submit"
                class="w-full"
                x-bind:disabled="!isComplete || submitting"
                arrow
            >
                <span x-show="!submitting">Verifikasi &amp; Lanjutkan</span>
                <span x-show="submitting" x-cloak>Memverifikasi…</span>
            </x-button>
        </form>

        {{-- Kirim ulang OTP dengan cooldown --}}
        <div class="flex flex-col gap-3 border-t border-line pt-4">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button
                    type="submit"
                    :disabled="resendIn > 0"
                    class="btn btn-outline w-full !border-line !text-forest-900 hover:!bg-mint-50 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <x-icon name="refresh-cw" class="size-4"/>
                    <span x-show="resendIn > 0">Kirim ulang kode dalam <span x-text="resendIn" class="tabular-nums"></span> dtk</span>
                    <span x-show="resendIn <= 0" x-cloak>Kirim ulang kode OTP</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-[40px] w-full items-center justify-center gap-2 rounded-full text-sm font-semibold text-ink-600 transition hover:bg-danger-soft hover:text-danger">
                    <x-icon name="log-out" class="size-4"/>Keluar dari akun ini
                </button>
            </form>
        </div>
    </div>
</x-layouts.auth>
