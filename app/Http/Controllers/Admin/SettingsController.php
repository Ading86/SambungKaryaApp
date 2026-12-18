<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Region;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings', [
            'categories' => Category::orderBy('id')->get(), 'regions' => Region::where('is_active', true)->orderBy('name')->get(),
            's' => collect(['platform_fee_percent', 'auto_confirm_days', 'require_verification', 'max_revisions', 'payment_due_hours', 'min_budget_per_talent', 'max_budget_per_talent', 'budget_step'])
                ->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'platform_fee_percent' => ['required', 'integer', 'between:0,30'],
            'auto_confirm_days' => ['required', 'integer', 'between:1,30'],
            'max_revisions' => ['required', 'integer', 'between:0,5'],
            'payment_due_hours' => ['required', 'integer', 'between:1,168'],
            'budget_step' => ['required', 'integer', 'min:1000'],
            'min_budget_per_talent' => ['required', 'integer', 'min:1000'],
            'max_budget_per_talent' => ['required', 'integer', 'gt:min_budget_per_talent'],
        ], ['max_budget_per_talent.gt' => 'Anggaran maksimal harus lebih besar dari minimal.'], [
            'platform_fee_percent' => 'persentase biaya platform', 'auto_confirm_days' => 'auto-konfirmasi (hari)', 'max_revisions' => 'maksimal revisi',
            'payment_due_hours' => 'batas bayar (jam)', 'budget_step' => 'kelipatan anggaran', 'min_budget_per_talent' => 'anggaran minimal', 'max_budget_per_talent' => 'anggaran maksimal',
        ]);

        foreach ($d as $k => $v) {
            Setting::put($k, $v);
        }
        Setting::put('require_verification', $request->boolean('require_verification'));
        ActivityLog::record('settings.updated', null, $request->user()->id, null, null, $d);

        return back()->with('success', 'Pengaturan tersimpan. Perubahan fee tidak mengubah transaksi yang sudah dibuat.');
    }

    /** Hanya nama/deskripsi/ikon/status aktif. Tidak bisa menambah atau menghapus kategori (tetap 3). */
    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:60'], 'description' => ['nullable', 'string', 'max:200'], 'icon' => ['nullable', 'regex:/^[a-z0-9\-]{2,40}$/']], ['icon.regex' => 'Nama ikon Lucide hanya huruf kecil, angka, dan tanda hubung.']);
        $category->update($d + ['is_active' => $request->boolean('is_active')]);
        ActivityLog::record('settings.category_updated', $category, $request->user()->id, meta: $d + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    /** Flag is_umkm_area hanya bisa diubah di sini. */
    public function updateServiceAreas(Request $request): RedirectResponse
    {
        $ids = collect($request->validate(['areas' => ['required', 'array', 'min:1'], 'areas.*' => ['string', 'exists:regions,id']], ['areas.required' => 'Pilih minimal satu wilayah layanan UMKM.'])['areas']);
        Region::query()->update(['is_umkm_area' => false]);
        Region::whereIn('id', $ids)->update(['is_umkm_area' => true]);
        ActivityLog::record('settings.service_areas', null, $request->user()->id, null, null, ['regions' => $ids->all()]);

        return back()->with('success', 'Wilayah layanan UMKM diperbarui.');
    }
}
