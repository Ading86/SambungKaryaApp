<x-layouts.auth title="Lupa kata sandi" heading="Lupa kata sandi?" subtitle="Masukkan email Anda. Kami kirim tautan untuk membuat kata sandi baru.">
    @if(session('status'))<p class="mb-4 rounded-xl bg-mint-100 p-3 text-sm font-semibold text-forest-700" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">@csrf
        <x-field name="email" label="Email" type="email" required autofocus/>
        <x-button type="submit" class="w-full" arrow>Kirim tautan</x-button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-bold text-forest-700 underline underline-offset-4">Kembali ke halaman masuk</a></p>
</x-layouts.auth>
