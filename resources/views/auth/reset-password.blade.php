<x-layouts.auth title="Buat kata sandi baru" heading="Buat kata sandi baru" subtitle="Pilih kata sandi yang mudah Anda ingat.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">@csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" required value="{{ old('email', $request->email) }}" readonly/>
        <x-field name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" hint="Minimal 8 karakter."/>
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password"/>
        <x-button type="submit" class="w-full">Simpan kata sandi</x-button>
    </form>
</x-layouts.auth>
