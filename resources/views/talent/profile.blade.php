<x-layouts.public title="Profil">
    <div class="mx-auto max-w-page px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-3xl sm:text-4xl">Profil Saya</h1><p class="mt-1 text-ink-600">Profil lengkap membantu UMKM mengenal dan memilih Anda.</p></div>
            <div class="flex gap-2"><x-button :href="route('talent.public', $profile->username)" variant="outline" size="sm" icon="eye">Lihat profil publik</x-button><x-button :href="route('talent.portfolio')" size="sm" icon="images">Kelola portofolio</x-button></div></div>
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
            <form method="POST" action="{{ route('talent.profile.update') }}" enctype="multipart/form-data" class="space-y-6">@csrf @method('PUT')
                <section class="card p-6"><h2 class="mb-4 text-xl">Identitas</h2>@include('talent.partials.identity')</section>
                <section class="card p-6"><h2 class="mb-4 text-xl">Keahlian</h2>@include('talent.partials.skills')</section>
                <section class="card p-6"><h2 class="mb-4 text-xl">Tautan</h2>@include('talent.partials.links')</section>
                <x-button type="submit">Simpan profil</x-button>
            </form>
            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start"><x-profile-completeness :check="$check"/></aside>
        </div>
    </div>
</x-layouts.public>
