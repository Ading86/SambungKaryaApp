<x-dynamic-component :component="'layouts.'.$layout" title="Pengaturan Akun">
    <div class="{{ $layout === 'public' ? 'mx-auto max-w-xl px-4 py-8 sm:px-6' : 'max-w-xl' }}">
        <h1 class="text-3xl">Pengaturan Akun</h1><p class="mt-1 text-ink-600">{{ $user->email }}</p>
        <form method="POST" action="{{ route('account.preferences') }}" class="card mt-6 space-y-3 p-6">@csrf @method('PUT')
            <h2 class="text-xl">Notifikasi email</h2>
            <label class="flex min-h-[44px] items-start gap-3"><input type="checkbox" name="notify_email" value="1" @checked($user->notify_email) class="mt-1 size-5 rounded border-line text-forest-700"><span class="text-sm">Kirim email saat ada lamaran, pembayaran, hasil kerja, dan pencairan dana. Notifikasi di dalam aplikasi tetap aktif.</span></label>
            <x-button type="submit" size="sm">Simpan preferensi</x-button></form>
        <form method="POST" action="{{ route('account.password') }}" class="card mt-6 space-y-4 p-6">@csrf @method('PUT')
            <h2 class="text-xl">{{ $user->hasPassword() ? 'Ganti kata sandi' : 'Buat kata sandi' }}</h2>
            @unless($user->hasPassword())<p class="text-sm text-ink-600">Anda masuk dengan Google. Buat kata sandi agar bisa juga masuk dengan email.</p>@endunless
            @if($user->hasPassword())<x-field name="current_password" label="Kata sandi saat ini" type="password" required autocomplete="current-password"/>@endif
            <x-field name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" hint="Minimal 8 karakter."/>
            <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" required autocomplete="new-password"/>
            <x-button type="submit">Simpan</x-button></form>
    </div>
</x-dynamic-component>
