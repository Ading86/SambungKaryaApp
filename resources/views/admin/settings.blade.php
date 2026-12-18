<x-layouts.admin title="Pengaturan">
    <div>
        <h1 class="text-3xl font-extrabold sm:text-4xl">Pengaturan Platform</h1>
        <p class="mt-1 text-sm text-ink-600 sm:text-base">Atur biaya platform, batas anggaran, kategori layanan, dan wilayah jangkauan UMKM.</p>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.15fr_1fr] xl:items-start">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="card space-y-5 p-6">
            @csrf @method('PUT')
            <h2 class="text-xl font-extrabold">Biaya &amp; Aturan Platform</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="platform_fee_percent" label="Biaya platform (% dipotong dari talenta)" type="number" min="0" max="30" required value="{{ old('platform_fee_percent', $s['platform_fee_percent']) }}" hint="Hanya berlaku untuk kolaborasi baru. Transaksi lama tidak berubah."/>
                <x-field name="auto_confirm_days" label="Auto-konfirmasi hasil (hari)" type="number" min="1" max="30" required value="{{ old('auto_confirm_days', $s['auto_confirm_days']) }}"/>
                <x-field name="max_revisions" label="Maksimal revisi" type="number" min="0" max="5" required value="{{ old('max_revisions', $s['max_revisions']) }}"/>
                <x-field name="payment_due_hours" label="Batas waktu bayar (jam)" type="number" min="1" max="168" required value="{{ old('payment_due_hours', $s['payment_due_hours']) }}"/>
                <x-field name="min_budget_per_talent" label="Anggaran minimal per talenta (Rp)" type="number" required value="{{ old('min_budget_per_talent', $s['min_budget_per_talent']) }}"/>
                <x-field name="max_budget_per_talent" label="Anggaran maksimal per talenta (Rp)" type="number" required value="{{ old('max_budget_per_talent', $s['max_budget_per_talent']) }}"/>
                <x-field name="budget_step" label="Kelipatan anggaran (Rp)" type="number" required value="{{ old('budget_step', $s['budget_step']) }}"/>
            </div>
            <label class="flex min-h-[44px] items-start gap-3 rounded-2xl bg-cream-50 p-3.5">
                <input type="checkbox" name="require_verification" value="1" @checked(old('require_verification', $s['require_verification'])) class="mt-1 size-5 rounded border-line text-forest-700">
                <span>
                    <span class="font-bold text-forest-900">Wajib verifikasi akun</span>
                    <span class="block text-sm text-ink-600">Bila aktif, UMKM belum bisa memposting dan talenta belum bisa melamar sebelum diverifikasi admin.</span>
                </span>
            </label>
            <x-button type="submit">Simpan pengaturan</x-button>
        </form>

        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="text-xl font-extrabold">Kategori Layanan (3 Resmi)</h2>
                <p class="mt-0.5 text-sm text-ink-600">Hanya nama, deskripsi, ikon, dan status aktif yang bisa diubah.</p>
                <div class="mt-4 space-y-4">
                    @foreach($categories as $c)
                        <form method="POST" action="{{ route('admin.settings.category', $c) }}" class="grid gap-3 rounded-2xl border border-line bg-cream-50/60 p-4 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <x-field :name="'name'" label="Nama" required value="{{ $c->name }}" id="cn{{ $c->id }}"/>
                            <x-field name="icon" label="Ikon (Lucide)" value="{{ $c->icon }}" id="ci{{ $c->id }}"/>
                            <div class="sm:col-span-2">
                                <label class="field-label" for="cd{{ $c->id }}">Deskripsi</label>
                                <input id="cd{{ $c->id }}" name="description" value="{{ $c->description }}" class="field">
                            </div>
                            <label class="flex min-h-[40px] items-center gap-2">
                                <input type="checkbox" name="is_active" value="1" @checked($c->is_active) class="size-5 rounded border-line text-forest-700">
                                <span class="text-sm font-semibold">Aktif</span>
                            </label>
                            <div class="text-right"><button class="btn btn-outline btn-sm !min-h-[38px]">Simpan</button></div>
                        </form>
                    @endforeach
                </div>
            </section>

            <section class="card p-6">
                <h2 class="text-xl font-extrabold">Wilayah Layanan UMKM</h2>
                <p class="mt-0.5 text-sm text-ink-600">UMKM hanya bisa mendaftar dan memposting proyek di wilayah yang dicentang.</p>
                <form method="POST" action="{{ route('admin.settings.areas') }}" class="mt-4">
                    @csrf @method('PUT')
                    <div class="grid gap-1 sm:grid-cols-2">
                        @foreach($regions as $r)
                            <label class="flex min-h-[42px] items-center gap-2.5 rounded-xl px-2 transition hover:bg-mint-50">
                                <input type="checkbox" name="areas[]" value="{{ $r->id }}" @checked($r->is_umkm_area) class="size-5 rounded border-line text-forest-700">
                                <span class="text-sm font-medium">{{ $r->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('areas')<p class="field-error">{{ $message }}</p>@enderror
                    <x-button type="submit" size="sm" class="mt-4">Simpan wilayah layanan</x-button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
