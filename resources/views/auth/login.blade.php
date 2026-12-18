<x-layouts.auth title="Masuk" heading="Selamat datang kembali" subtitle="Masuk untuk melanjutkan kolaborasi Anda.">
    @if(session('status'))<p class="mb-4 rounded-xl bg-mint-100 p-3 text-sm font-semibold text-forest-700">{{ session('status') }}</p>@endif
    <a href="{{ route('auth.google') }}" class="btn btn-outline w-full !border-line !text-forest-900 hover:!bg-mint-50">
        <img src="{{ asset_image('google-logo') }}" alt="" width="24" height="24" decoding="async" class="size-6" aria-hidden="true">
        Masuk dengan Google</a>
    <div class="my-6 flex items-center gap-3 text-sm text-ink-600"><span class="h-px flex-1 bg-line"></span>atau dengan email<span class="h-px flex-1 bg-line"></span></div>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">@csrf
        <x-field name="email" label="Email" type="email" required autocomplete="username"/>
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password"/>
        <div class="flex items-center justify-between gap-3 text-sm">
            <label class="inline-flex min-h-[44px] items-center gap-2"><input type="checkbox" name="remember" class="size-5 rounded border-line text-forest-700 focus:ring-forest-700"> Ingat saya</label>
            <a href="{{ route('password.request') }}" class="font-bold text-forest-700 underline underline-offset-4">Lupa kata sandi?</a>
        </div>
        <x-button type="submit" class="w-full" arrow>Masuk</x-button>
    </form>
    <p class="mt-6 text-center text-sm text-ink-600">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-forest-700 underline underline-offset-4">Daftar gratis</a></p>
</x-layouts.auth>
