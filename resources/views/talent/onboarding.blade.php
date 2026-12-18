@php $titles = [1 => 'Identitas', 2 => 'Keahlian', 3 => 'Portofolio', 4 => 'Tautan']; @endphp
<x-layouts.public title="Lengkapi Profil">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <ol class="mb-8 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-2" aria-label="Langkah">
            @foreach($titles as $n => $t)
                <li class="flex flex-col items-center gap-1.5 text-center text-xs font-bold sm:text-sm" @if($step === $n) aria-current="step" @endif>
                    <span @class(['inline-flex size-9 items-center justify-center rounded-full border-2', 'border-forest-700 bg-forest-700 text-white' => $step >= $n, 'border-line bg-white text-ink-600' => $step < $n])>
                        @if($step > $n)<x-icon name="check" class="size-4"/>@else{{ $n }}@endif
                    </span>{{ $t }}</li>
            @endforeach
        </ol>
        <div class="card p-6 sm:p-8" x-data="{ form: { title: '', description: '', year: '{{ now()->year }}', client_name: '', category_id: '{{ $profile->category_id }}', video_link: '' } }">
            <h1 class="text-2xl">{{ ['', 'Kenalkan diri Anda', 'Apa keahlian Anda?', 'Unggah karya pertama', 'Tautkan akun kreatif'][$step] }}</h1>
            <p class="mb-6 mt-1 text-ink-600">{{ ['', 'Foto dan nama membantu UMKM mengenal Anda.', 'Pilih satu kategori utama dan ceritakan pengalaman.', 'Minimal satu karya agar bisa melamar proyek.', 'Opsional. Instagram, TikTok, Behance, YouTube, dan lainnya.'][$step] }}</p>
            @if($step === 3)
                @if($portfolioCount > 0)<p class="mb-4 rounded-xl bg-mint-100 p-3 text-sm font-semibold text-forest-700">{{ $portfolioCount }} karya sudah tersimpan. Anda boleh menambah lagi atau lanjut.</p>@endif
                <form method="POST" action="{{ route('talent.onboarding.portfolio') }}" enctype="multipart/form-data">@csrf @include('talent.partials.portfolio-fields', ['p' => 'ob-'])
                    <div class="mt-6 flex flex-wrap gap-2"><x-button type="submit" arrow>Simpan karya & lanjut</x-button></div></form>
            @else
                <form method="POST" action="{{ route('talent.onboarding.save', $step) }}" enctype="multipart/form-data">@csrf
                    @include(['', 'talent.partials.identity', 'talent.partials.skills', '', 'talent.partials.links'][$step])
                    <div class="mt-6"><x-button type="submit" arrow>{{ $step === 4 ? 'Selesai' : 'Simpan & lanjut' }}</x-button></div></form>
            @endif
            <form method="POST" action="{{ route('talent.onboarding.skip', $step) }}" class="mt-4 flex justify-between text-sm">@csrf
                @if($step > 1)<a href="{{ route('talent.onboarding', $step - 1) }}" class="inline-flex min-h-[44px] items-center font-bold text-forest-700 underline">Kembali</a>@else<span></span>@endif
                <button class="inline-flex min-h-[44px] items-center font-bold text-ink-600 underline">Lewati dulu</button></form>
        </div>
    </div>
</x-layouts.public>
