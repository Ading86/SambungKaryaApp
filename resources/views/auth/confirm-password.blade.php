<x-guest-layout>
    <div class="mb-4 text-sm leading-relaxed text-ink-600">
        Konfirmasi kata sandi Anda sebelum melanjutkan ke area aman SambungKarya.
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password"/>

        <div class="flex justify-end mt-4">
            <x-primary-button>
                Konfirmasi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
