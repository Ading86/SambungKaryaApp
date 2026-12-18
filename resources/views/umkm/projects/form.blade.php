@php
    $editing = $project->exists;
    $val = fn ($k, $d = '') => old($k, $project->{$k} instanceof \BackedEnum ? $project->{$k}->value : ($project->{$k} instanceof \Carbon\CarbonInterface ? $project->{$k}->format('Y-m-d') : ($project->{$k} ?? $d)));
    $stepFields = [1 => ['category_id', 'title'], 2 => ['description', 'expected_output', 'work_mode', 'region_id', 'apply_until', 'deadline', 'attachments', 'attachments.0'], 3 => ['talent_needed', 'budget_per_talent']];
    $startStep = 1;
    foreach ($stepFields as $s => $fields) { foreach ($fields as $fl) { if ($errors->has($fl)) { $startStep = $s; break 2; } } }
    $state = [
        'category_id' => (string) $val('category_id'), 'title' => $val('title'), 'description' => $val('description'), 'expected_output' => $val('expected_output'),
        'work_mode' => $val('work_mode', 'remote'), 'region_id' => (string) $val('region_id'),
        'apply_until' => $val('apply_until', now()->addDays(14)->format('Y-m-d')), 'deadline' => $val('deadline', now()->addDays(30)->format('Y-m-d')),
        'talent_needed' => (int) $val('talent_needed', 1), 'budget_per_talent' => (int) $val('budget_per_talent', 100000),
    ];
@endphp
<x-layouts.umkm :title="$editing ? 'Ubah Proyek' : 'Buat Proyek'">
    <h1 class="text-3xl sm:text-4xl">{{ $editing ? 'Ubah Proyek' : 'Buat Proyek Baru' }}</h1>
    <p class="mt-1 text-ink-600">Ikuti 4 langkah singkat. Anda bisa menyimpan sebagai draf kapan saja.</p>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('umkm.projects.update', $project) : route('umkm.projects.store') }}" novalidate
          x-data="{
              step: {{ $startStep }}, f: @js($state), limits: @js($limits), locked: @js($locked),
              cats: @js($categories->pluck('name', 'id')), regs: @js($regions->pluck('name', 'id')), files: [],
              modes: { remote: 'Jarak jauh', onsite: 'Di lokasi', hybrid: 'Campuran' },
              rp(n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); },
              get total() { return (Number(this.f.budget_per_talent) || 0) * (Number(this.f.talent_needed) || 0); },
              bump(d) { if (this.locked) return; this.f.budget_per_talent = Math.min(this.limits.max, Math.max(this.limits.min, (Number(this.f.budget_per_talent) || this.limits.min) + d * this.limits.step)); },
              people(d) { if (this.locked) return; this.f.talent_needed = Math.min(20, Math.max(1, (Number(this.f.talent_needed) || 1) + d)); },
              next() { const ok = [...this.$refs['s' + this.step].querySelectorAll('input,textarea,select')].every((el) => el.disabled || el.reportValidity()); if (ok) { this.step++; window.scrollTo({ top: 0, behavior: 'smooth' }); } },
              back() { this.step--; window.scrollTo({ top: 0, behavior: 'smooth' }); },
          }" class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
        @csrf @if($editing) @method('PUT') @endif

        <div>
            {{-- Stepper --}}
            <ol class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-2" aria-label="Langkah">
                @foreach(['Kebutuhan', 'Detail & hasil', 'Anggaran & talenta', 'Tinjau'] as $i => $t)
                    <li class="flex flex-col items-center gap-1.5 text-center text-xs font-bold sm:text-sm" :aria-current="step === {{ $i + 1 }} ? 'step' : null">
                        <span class="inline-flex size-9 items-center justify-center rounded-full border-2 transition" :class="step >= {{ $i + 1 }} ? 'border-forest-700 bg-forest-700 text-white' : 'border-line bg-white text-ink-600'">
                            <template x-if="step > {{ $i + 1 }}"><x-icon name="check" class="size-4"/></template><span x-show="step <= {{ $i + 1 }}">{{ $i + 1 }}</span></span>
                        <span :class="step === {{ $i + 1 }} ? 'text-forest-900' : 'text-ink-600'">{{ $t }}</span>
                    </li>
                @endforeach
            </ol>

            {{-- Langkah 1 --}}
            <section x-ref="s1" x-show="step === 1" class="card space-y-5 p-5 sm:p-7">
                <div><h2 class="text-xl">Apa yang Anda butuhkan?</h2><p class="field-hint">Pilih jenis kreator yang paling sesuai.</p></div>
                <fieldset><legend class="sr-only">Kategori</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach($categories as $c)
                            <label class="cursor-pointer"><input type="radio" name="category_id" value="{{ $c->id }}" x-model="f.category_id" required class="peer sr-only">
                                <span class="flex min-h-[44px] flex-col gap-1.5 rounded-2xl border-2 border-line bg-white p-4 transition peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500">
                                    <x-icon :name="$c->icon" class="size-6 text-forest-700"/><span class="font-extrabold">{{ $c->name }}</span><span class="text-xs text-ink-600">{{ $c->description }}</span></span></label>
                        @endforeach
                    </div>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>
                <div><label for="title" class="field-label">Judul proyek</label>
                    <input id="title" name="title" x-model="f.title" required minlength="5" maxlength="120" class="field" placeholder="Contoh: Desain logo untuk Kopi Kita">
                    <p class="field-hint">Tulis singkat dan jelas. Contoh: "Edit video promo roti 60 detik".</p>
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror</div>
            </section>

            {{-- Langkah 2 --}}
            <section x-ref="s2" x-show="step === 2" x-cloak class="card space-y-5 p-5 sm:p-7">
                <div><h2 class="text-xl">Ceritakan detail dan hasil yang diharapkan</h2></div>
                <div><label for="description" class="field-label">Penjelasan kebutuhan</label>
                    <textarea id="description" name="description" x-model="f.description" rows="5" required minlength="30" maxlength="5000" class="field" placeholder="Contoh: Kami toko roti di Kota Bogor. Kami butuh logo baru yang hangat dan mudah dikenali untuk kemasan dan Instagram."></textarea>
                    <p class="field-hint">Minimal 30 karakter. Ceritakan usaha Anda, gaya yang disukai, dan tujuan proyek.</p>
                    @error('description')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="expected_output" class="field-label">Hasil yang diharapkan</label>
                    <textarea id="expected_output" name="expected_output" x-model="f.expected_output" rows="3" required maxlength="1500" class="field" placeholder="Contoh: 3 pilihan logo, file PNG dan PDF, siap cetak."></textarea>
                    @error('expected_output')<p class="field-error">{{ $message }}</p>@enderror</div>
                <fieldset><legend class="field-label">Cara pengerjaan</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach(['remote' => ['Jarak jauh', 'laptop'], 'onsite' => ['Di lokasi', 'map-pin'], 'hybrid' => ['Campuran', 'shuffle']] as $v => [$t, $i])
                            <label class="cursor-pointer"><input type="radio" name="work_mode" value="{{ $v }}" x-model="f.work_mode" class="peer sr-only">
                                <span class="flex min-h-[44px] flex-col items-center gap-1 rounded-2xl border-2 border-line bg-white p-3 text-sm font-bold peer-checked:border-forest-700 peer-checked:bg-mint-50 peer-focus-visible:outline peer-focus-visible:outline-[3px] peer-focus-visible:outline-accent-500"><x-icon :name="$i" class="size-5 text-forest-700"/>{{ $t }}</span></label>
                        @endforeach
                    </div>
                    @error('work_mode')<p class="field-error">{{ $message }}</p>@enderror</fieldset>
                <div><label for="region_id" class="field-label">Lokasi usaha</label>
                    <select id="region_id" name="region_id" x-model="f.region_id" required class="field"><option value="">Pilih Kota atau Kabupaten Bogor</option>@foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
                    <p class="field-hint" x-show="f.work_mode !== 'remote'">Kreator akan melihat: "Pengerjaan di <span x-text="regs[f.region_id] || 'Bogor'"></span>".</p>
                    @error('region_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="apply_until" class="field-label">Batas melamar</label><input id="apply_until" type="date" name="apply_until" x-model="f.apply_until" required min="{{ now()->format('Y-m-d') }}" class="field">
                        <p class="field-hint">Setelah tanggal ini lamaran ditutup.</p>@error('apply_until')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="deadline" class="field-label">Batas pengerjaan</label><input id="deadline" type="date" name="deadline" x-model="f.deadline" required :min="f.apply_until" class="field">
                        <p class="field-hint">Hasil kerja harus selesai sebelum tanggal ini.</p>@error('deadline')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
                <div><label for="attachments" class="field-label">Lampiran referensi <span class="font-normal text-ink-600">(opsional)</span></label>
                    <input id="attachments" type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" @change="files = [...$event.target.files].map(f => f.name)" class="field !p-2 file:mr-3 file:rounded-full file:border-0 file:bg-mint-100 file:px-4 file:py-2 file:font-bold file:text-forest-700">
                    <p class="field-hint">PDF, gambar, atau Word. Maksimal 5 berkas, masing-masing 5 MB.</p>
                    <ul class="mt-1 text-sm text-ink-600"><template x-for="n in files"><li x-text="n"></li></template></ul>
                    @if($editing && $project->attachments->isNotEmpty())<ul class="mt-2 space-y-1 text-sm">@foreach($project->attachments as $a)<li><a class="font-semibold text-forest-700 underline" href="{{ route('attachments.show', $a) }}">{{ $a->original_name }}</a></li>@endforeach</ul>@endif
                    @error('attachments')<p class="field-error">{{ $message }}</p>@enderror @error('attachments.*')<p class="field-error">{{ $message }}</p>@enderror</div>
            </section>

            {{-- Langkah 3 --}}
            <section x-ref="s3" x-show="step === 3" x-cloak class="card space-y-6 p-5 sm:p-7">
                <div><h2 class="text-xl">Anggaran dan jumlah talenta</h2><p class="field-hint">Anda yang menentukan harga. Kreator tidak menawar.</p></div>
                @if($locked)<p class="rounded-xl bg-cream-100 p-3 text-sm font-semibold text-accent-700">Anggaran dan jumlah talenta tidak bisa diubah karena sudah ada talenta yang dipilih.</p>@endif
                <div><label for="budget_per_talent" class="field-label">Anggaran per talenta</label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="bump(-1)" :disabled="locked" class="inline-flex size-12 items-center justify-center rounded-full border-2 border-forest-700 text-forest-700 hover:bg-mint-100 disabled:opacity-40" aria-label="Kurangi anggaran"><x-icon name="minus"/></button>
                        <input id="budget_per_talent" type="number" inputmode="numeric" name="budget_per_talent" x-model.number="f.budget_per_talent" :min="limits.min" :max="limits.max" :step="limits.step" :disabled="locked" required class="field text-center text-xl font-extrabold">
                        <button type="button" @click="bump(1)" :disabled="locked" class="inline-flex size-12 items-center justify-center rounded-full border-2 border-forest-700 text-forest-700 hover:bg-mint-100 disabled:opacity-40" aria-label="Tambah anggaran"><x-icon name="plus"/></button>
                    </div>
                    <p class="field-hint">Rentang yang umum: {{ rupiah($limits['min']) }}–{{ rupiah($limits['max']) }} per talenta, kelipatan {{ rupiah($limits['step']) }}.</p>
                    @error('budget_per_talent')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="talent_needed" class="field-label">Jumlah talenta yang dibutuhkan</label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="people(-1)" :disabled="locked" class="inline-flex size-12 items-center justify-center rounded-full border-2 border-forest-700 text-forest-700 hover:bg-mint-100 disabled:opacity-40" aria-label="Kurangi talenta"><x-icon name="minus"/></button>
                        <input id="talent_needed" type="number" inputmode="numeric" name="talent_needed" x-model.number="f.talent_needed" min="1" max="20" :disabled="locked" required class="field text-center text-xl font-extrabold">
                        <button type="button" @click="people(1)" :disabled="locked" class="inline-flex size-12 items-center justify-center rounded-full border-2 border-forest-700 text-forest-700 hover:bg-mint-100 disabled:opacity-40" aria-label="Tambah talenta"><x-icon name="plus"/></button>
                    </div>
                    @error('talent_needed')<p class="field-error">{{ $message }}</p>@enderror</div>
                <p class="rounded-xl bg-mint-50 p-3 text-sm text-forest-900">Anda membayar tepat sesuai anggaran, tanpa biaya tambahan. Dana ditahan aman sampai Anda menerima hasil kerja.</p>
            </section>

            {{-- Langkah 4 --}}
            <section x-show="step === 4" x-cloak class="card space-y-4 p-5 sm:p-7">
                <div><h2 class="text-xl">Tinjau sebelum diterbitkan</h2><p class="field-hint">Pastikan semuanya sudah benar. Anggaran tidak bisa diubah setelah ada talenta dipilih.</p></div>
                <dl class="divide-y divide-line text-sm">
                    @foreach([['Kategori', 'cats[f.category_id]'], ['Judul', 'f.title'], ['Cara pengerjaan', 'modes[f.work_mode]'], ['Lokasi', 'regs[f.region_id]'], ['Batas melamar', 'f.apply_until'], ['Batas pengerjaan', 'f.deadline'], ['Anggaran per talenta', 'rp(f.budget_per_talent)'], ['Jumlah talenta', 'f.talent_needed']] as [$l, $x])
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-ink-600">{{ $l }}</dt><dd class="text-right font-bold" x-text="{{ $x }} || '-'"></dd></div>
                    @endforeach
                    <div class="flex justify-between gap-4 py-3"><dt class="font-bold">Total estimasi</dt><dd class="text-lg font-extrabold" x-text="rp(total)"></dd></div>
                </dl>
                <p class="rounded-xl bg-cream-50 p-3 text-sm"><span class="font-bold">Deskripsi:</span> <span x-text="f.description"></span></p>
                @if($errors->any() && ! $errors->hasAny(array_merge(...array_values($stepFields))))<p class="field-error">{{ $errors->first() }}</p>@endif
            </section>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <button type="button" x-show="step > 1" @click="back()" class="btn btn-outline"><x-icon name="arrow-left" class="size-4"/>Kembali</button><span x-show="step === 1"></span>
                <div class="flex flex-wrap gap-2">
                    <button type="button" x-show="step < 4" @click="next()" class="btn btn-primary">Lanjut<x-icon name="arrow-right" class="btn-arrow size-4"/></button>
                    <template x-if="step === 4"><span class="flex flex-wrap gap-2">
                        <button type="submit" name="action" value="draft" class="btn btn-outline">Simpan sebagai draf</button>
                        <button type="submit" name="action" value="publish" class="btn btn-primary">Terbitkan proyek<x-icon name="arrow-right" class="btn-arrow size-4"/></button></span></template>
                </div>
            </div>
        </div>

        {{-- Pratinjau total --}}
        <aside class="lg:sticky lg:top-24 lg:self-start" aria-label="Pratinjau anggaran">
            <div class="card overflow-hidden">
                <div class="bg-forest-700 p-5 text-white"><p class="text-sm font-semibold text-mint-100">Total estimasi anggaran</p>
                    <p class="mt-1 text-3xl font-extrabold text-white" x-text="rp(total)" aria-live="polite"></p>
                    <p class="mt-1 text-sm text-mint-100"><span x-text="rp(f.budget_per_talent)"></span> × <span x-text="f.talent_needed"></span> talenta</p></div>
                <ul class="space-y-2 p-5 text-sm text-ink-600">
                    <li class="flex gap-2"><x-icon name="shield-check" class="size-4 shrink-0 text-forest-700"/>Dana ditahan sampai hasil Anda terima.</li>
                    <li class="flex gap-2"><x-icon name="refresh-cw" class="size-4 shrink-0 text-forest-700"/>Maksimal 2 kali revisi per talenta.</li>
                    <li class="flex gap-2"><x-icon name="circle-check" class="size-4 shrink-0 text-forest-700"/>Tanpa biaya tambahan untuk Anda.</li>
                </ul>
            </div>
        </aside>
    </form>
</x-layouts.umkm>
