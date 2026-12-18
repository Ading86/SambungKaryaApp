<?php

namespace App\Http\Controllers\Talent;

use App\Enums\WorkMode;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use Illuminate\Http\Request;

class ExploreController extends Controller
{
    public function __invoke(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'exists:categories,slug'],
            'wilayah' => ['nullable', 'exists:regions,slug'],
            'min' => ['nullable', 'integer', 'min:0'],
            'max' => ['nullable', 'integer', 'min:0'],
            'remote' => ['nullable', 'boolean'],
            'sebelum' => ['nullable', 'date'],
        ]);

        $projects = Project::browsable()
            ->with(['category', 'umkmProfile.region', 'umkmProfile.user'])
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', "%$v%")->orWhere('description', 'like', "%$v%")))
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($f['wilayah'] ?? null, fn ($q, $v) => $q->whereHas('region', fn ($c) => $c->where('slug', $v)))
            ->when($f['min'] ?? null, fn ($q, $v) => $q->where('budget_per_talent', '>=', $v))
            ->when($f['max'] ?? null, fn ($q, $v) => $q->where('budget_per_talent', '<=', $v))
            ->when($f['remote'] ?? null, fn ($q) => $q->where('work_mode', WorkMode::Remote->value))
            ->when($f['sebelum'] ?? null, fn ($q, $v) => $q->whereDate('deadline', '<=', $v))
            ->latest('published_at')->paginate(8)->withQueryString();

        return view('talent.explore', [
            'projects' => $projects,
            'categories' => Category::active()->orderBy('id')->get(),
            'regions' => Region::umkmArea()->orderBy('name')->get(), // lokasi proyek = Kota/Kab. Bogor
            'filters' => $f,
            'profile' => $request->user()->talentProfile,
        ]);
    }
}
