<x-layouts.public title="Portofolio">
    <div class="mx-auto max-w-page px-4 py-8 sm:px-6"
         x-data="{
            items: @js($items->pluck('id')), modal: false, form: {}, editId: null, media: [],
            blank() { return { title: '', description: '', year: '{{ now()->year }}', client_name: '', category_id: '{{ $profile->category_id ?? $categories->first()->id }}', video_link: '' }; },
            openNew() { this.editId = null; this.form = this.blank(); this.media = []; this.modal = true; },
            openEdit(it) { this.editId = it.id; this.form = { title: it.title, description: it.description || '', year: it.year || '', client_name: it.client_name || '', category_id: String(it.category_id || ''), video_link: '' }; this.media = it.media; this.modal = true; },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; [this.items[i], this.items[j]] = [this.items[j], this.items[i]]; this.save(); },
            drag: null,
            drop(to) { if (this.drag === null || this.drag === to) return; const [m] = this.items.splice(this.drag, 1); this.items.splice(to, 0, m); this.drag = null; this.save(); },
            async save() { await fetch('{{ route('talent.portfolio.reorder') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ ids: this.items }) }); },
         }">
        <div class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-3xl sm:text-4xl">Portofolio</h1><p class="mt-1 text-ink-600">Seret kartu (atau pakai tombol panah) untuk mengatur urutan.</p></div>
            <x-button type="button" icon="plus" @click="openNew()">Tambah karya</x-button></div>

        @if($errors->any())<p class="mt-4 rounded-xl bg-danger-soft p-3 text-sm font-semibold text-danger">{{ $errors->first() }}</p>@endif

        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Daftar karya">
            @forelse($items as $it)
                @php $payload = ['id' => $it->id, 'title' => $it->title, 'description' => $it->description, 'year' => $it->year, 'client_name' => $it->client_name, 'category_id' => $it->category_id,
                    'media' => $it->media->map(fn ($m) => ['id' => $m->id, 'type' => $m->type, 'name' => $m->type === 'video_link' ? $m->path_or_url : basename($m->path_or_url), 'thumb' => $m->type === 'image' ? $m->thumb_url : null])->all()]; @endphp
                <li class="card overflow-hidden" draggable="true" :style="{ order: items.indexOf({{ $it->id }}) }"
                    @dragstart="drag = items.indexOf({{ $it->id }})" @dragover.prevent @drop.prevent="drop(items.indexOf({{ $it->id }}))">
                    <img src="{{ $it->media->first()?->thumb_url ?? asset_image('fallback') }}" alt="{{ $it->title }}" loading="lazy" decoding="async" class="aspect-[4/3] w-full bg-mint-100 object-cover">
                    <div class="p-4"><h2 class="truncate text-base">{{ $it->title }}</h2><p class="text-sm text-ink-600">{{ $it->category?->name }} · {{ $it->year }} · {{ $it->media->count() }} media</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm" @click="openEdit(@js($payload))">Ubah</button>
                            <x-confirm-form :action="route('talent.portfolio.destroy', $it)" method="DELETE" label="Hapus" variant="danger" title="Hapus karya ini?" text="Karya akan hilang dari profil Anda." confirm="Ya, hapus"/>
                            <span class="ml-auto flex"><button type="button" @click="move(items.indexOf({{ $it->id }}), -1)" class="inline-flex size-11 items-center justify-center rounded-full hover:bg-mint-100" aria-label="Naikkan {{ $it->title }}"><x-icon name="arrow-up" class="size-4"/></button>
                                <button type="button" @click="move(items.indexOf({{ $it->id }}), 1)" class="inline-flex size-11 items-center justify-center rounded-full hover:bg-mint-100" aria-label="Turunkan {{ $it->title }}"><x-icon name="arrow-down" class="size-4"/></button></span></div></div>
                </li>
            @empty
                <li class="sm:col-span-2 lg:col-span-3"><x-empty-state icon="images" title="Belum ada karya" text="Tambahkan karya terbaik Anda. Minimal satu karya agar bisa melamar proyek."><x-button type="button" icon="plus" @click="openNew()">Tambah karya pertama</x-button></x-empty-state></li>
            @endforelse
        </ul>

        <template x-teleport="body">
            <div x-show="modal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="pf-title">
                <div class="absolute inset-0 bg-forest-900/50" @click="modal = false"></div>
                <div x-show="modal" x-transition x-trap.noscroll="modal" @keydown.escape.window="modal = false" class="card relative max-h-[90vh] w-full max-w-xl overflow-y-auto p-6">
                    <h2 id="pf-title" class="text-xl" x-text="editId ? 'Ubah karya' : 'Tambah karya'"></h2>
                    <form method="POST" enctype="multipart/form-data" :action="editId ? '{{ url('/talenta/portofolio') }}/' + editId : '{{ route('talent.portfolio.store') }}'" class="mt-4">@csrf
                        <template x-if="editId"><input type="hidden" name="_method" value="PUT"></template>
                        @include('talent.partials.portfolio-fields', ['p' => 'pm-'])
                        <template x-if="editId && media.length"><fieldset class="mt-4"><legend class="field-label">Media saat ini (centang untuk menghapus)</legend>
                            <ul class="space-y-1 text-sm"><template x-for="m in media" :key="m.id"><li><label class="flex min-h-[44px] items-center gap-2"><input type="checkbox" name="remove_media[]" :value="m.id" class="size-5 rounded border-line text-danger"><span x-text="m.type + ': ' + m.name" class="truncate"></span></label></li></template></ul></fieldset></template>
                        <div class="mt-6 flex justify-end gap-2"><button type="button" class="btn btn-outline btn-sm" @click="modal = false">Batal</button><button type="submit" class="btn btn-primary btn-sm">Simpan</button></div>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-layouts.public>
