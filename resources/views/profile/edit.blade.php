<x-app-layout title="Pengaturan akun">
    <x-slot name="header">
        <h1 class="page-title font-bold">
            Pengaturan akun
        </h1>
    </x-slot>

    <div class="space-y-5">
        <p class="page-lead">Kelola informasi profil, keamanan, dan akses akun Anda.</p>
        <section class="card p-5 sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </section>
        <section class="card p-5 sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.update-password-form')
            </div>
        </section>
        <section class="card border-danger/20 p-5 sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.delete-user-form')
            </div>
        </section>
    </div>
</x-app-layout>
