<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    public function index()
    {
        return view('admin.regions', ['regions' => Region::query()
            ->withCount(['umkmProfiles', 'talentProfiles'])->orderByDesc('is_umkm_area')->orderBy('name')->get()]);
    }

    /** Pengelola wilayah TIDAK bisa mengubah is_umkm_area (hanya lewat Pengaturan). */
    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:regions,name'], 'type' => ['required', Rule::in(['kota', 'kabupaten'])]], [], ['name' => 'nama wilayah', 'type' => 'jenis']);
        $region = Region::create(['name' => $d['name'], 'slug' => Str::slug($d['name']), 'type' => $d['type'], 'is_umkm_area' => false, 'is_active' => true]);
        ActivityLog::record('region.created', $region, $request->user()->id, meta: ['name' => $region->name, 'type' => $region->type]);

        return back()->with('success', 'Wilayah ditambahkan.');
    }

    public function update(Request $request, Region $region): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('regions', 'name')->ignore($region->id)], 'type' => ['required', Rule::in(['kota', 'kabupaten'])], 'is_active' => ['nullable', 'boolean']]);
        if ($region->is_umkm_area && ! $request->boolean('is_active')) {
            return back()->with('error', 'Wilayah layanan UMKM tidak bisa dinonaktifkan dari sini.');
        }
        $region->update(['name' => $d['name'], 'slug' => Str::slug($d['name']), 'type' => $d['type'], 'is_active' => $request->boolean('is_active')]);
        ActivityLog::record('region.updated', $region, $request->user()->id, meta: ['name' => $region->name, 'is_active' => $region->is_active]);

        return back()->with('success', 'Wilayah diperbarui.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        if ($region->is_umkm_area || $region->umkmProfiles()->exists() || $region->talentProfiles()->exists()) {
            return back()->with('error', 'Wilayah masih dipakai atau merupakan wilayah layanan, tidak bisa dihapus.');
        }
        ActivityLog::record('region.deleted', $region, auth()->id(), meta: ['name' => $region->name]);
        $region->delete();

        return back()->with('success', 'Wilayah dihapus.');
    }
}
