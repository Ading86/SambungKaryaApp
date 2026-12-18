@props(['category', 'href' => '#', 'subtitle' => null, 'cta' => 'Lihat detail kategori'])
<a href="{{ $href }}" class="card card-hover group flex flex-col overflow-hidden">
    <div class="aspect-[4/3] overflow-hidden border-b border-line bg-mint-100">
        <img src="{{ asset_image('kategori-'.$category->slug) }}" alt="Ilustrasi {{ $category->name }}" width="400" height="300" loading="lazy" decoding="async" class="size-full object-cover transition duration-200 group-hover:scale-[1.02]">
    </div>
    <div class="flex flex-1 flex-col justify-between gap-2 p-4">
        <div>
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-base font-extrabold text-forest-900">{{ $category->name }}</h3>
                <x-icon :name="$category->icon ?? 'palette'" class="size-4 shrink-0 text-forest-700"/>
            </div>
            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-ink-600">{{ $subtitle ?? $category->description }}</p>
        </div>
        <span class="text-xs font-bold text-forest-700 group-hover:underline">{{ $cta }}</span>
    </div>
</a>
