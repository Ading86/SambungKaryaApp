{{-- Dipakai di onboarding & modal manajer portofolio. Alpine state: form (opsional) --}}
<div class="space-y-4">
    <div><label class="field-label" for="{{ $p ?? '' }}title">Judul karya</label><input id="{{ $p ?? '' }}title" name="title" required maxlength="120" x-model="form.title" class="field" placeholder="Contoh: Logo Kopi Kita">@error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="field-label" for="{{ $p ?? '' }}description">Deskripsi</label><textarea id="{{ $p ?? '' }}description" name="description" rows="3" maxlength="1500" x-model="form.description" class="field"></textarea></div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="field-label" for="{{ $p ?? '' }}year">Tahun</label><input id="{{ $p ?? '' }}year" type="number" name="year" min="2000" max="{{ now()->year + 1 }}" x-model="form.year" class="field"></div>
        <div class="sm:col-span-2"><label class="field-label" for="{{ $p ?? '' }}client">Dibuat untuk (opsional)</label><input id="{{ $p ?? '' }}client" name="client_name" maxlength="120" x-model="form.client_name" class="field" placeholder="Nama usaha/klien"></div>
    </div>
    <div><label class="field-label" for="{{ $p ?? '' }}category">Kategori</label>
        <select id="{{ $p ?? '' }}category" name="category_id" x-model="form.category_id" class="field">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
    <div><label class="field-label" for="{{ $p ?? '' }}images">Gambar (bisa lebih dari satu)</label>
        <input id="{{ $p ?? '' }}images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="field !p-2 file:mr-3 file:rounded-full file:border-0 file:bg-mint-100 file:px-4 file:py-2 file:font-bold file:text-forest-700">
        <p class="field-hint">JPG, PNG, atau WebP. Maksimal 8 gambar, masing-masing 5 MB.</p>@error('images')<p class="field-error">{{ $message }}</p>@enderror @error('images.*')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="field-label" for="{{ $p ?? '' }}video">Tautan video (opsional)</label><input id="{{ $p ?? '' }}video" type="url" name="video_link" x-model="form.video_link" class="field" placeholder="https://youtube.com/…">
        <p class="field-hint">YouTube, Vimeo, atau Google Drive.</p>@error('video_link')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="field-label" for="{{ $p ?? '' }}pdf">Berkas PDF (opsional)</label><input id="{{ $p ?? '' }}pdf" type="file" name="pdf" accept="application/pdf" class="field !p-2 file:mr-3 file:rounded-full file:border-0 file:bg-mint-100 file:px-4 file:py-2 file:font-bold file:text-forest-700">
        <p class="field-hint">Maksimal 10 MB.</p>@error('pdf')<p class="field-error">{{ $message }}</p>@enderror</div>
</div>
