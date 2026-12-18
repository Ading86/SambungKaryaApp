<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\PortfolioRequest;
use App\Models\Category;
use App\Models\PortfolioItem;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $service) {}

    public function index(Request $request)
    {
        $profile = $request->user()->talentProfile;

        return view('talent.portfolio', [
            'items' => $profile->portfolioItems()->with(['media', 'category'])->get(),
            'categories' => Category::active()->orderBy('id')->get(), 'profile' => $profile,
        ]);
    }

    public function store(PortfolioRequest $request): RedirectResponse
    {
        if (! $request->hasFile('images') && ! $request->hasFile('pdf') && ! $request->filled('video_link')) {
            return back()->withInput()->withErrors(['images' => 'Unggah minimal satu gambar, PDF, atau tautan video.']);
        }
        $this->service->store($request->user()->talentProfile, $request->validated(), $request->file('images', []), $request->file('pdf'), $request->input('video_link'));

        return redirect()->route('talent.portfolio')->with('success', 'Karya ditambahkan.');
    }

    public function update(PortfolioRequest $request, PortfolioItem $item): RedirectResponse
    {
        $this->own($request, $item);
        $this->service->update($item, $request->validated(), $request->file('images', []), $request->file('pdf'), $request->input('video_link'), $request->input('remove_media', []));

        return redirect()->route('talent.portfolio')->with('success', 'Karya diperbarui.');
    }

    public function destroy(Request $request, PortfolioItem $item): RedirectResponse
    {
        $this->own($request, $item);
        $this->service->delete($item);

        return redirect()->route('talent.portfolio')->with('success', 'Karya dihapus.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['uuid']])['ids'];
        $this->service->reorder($request->user()->talentProfile, $ids);

        return response()->json(['ok' => true]);
    }

    /** Cegah IDOR: item harus milik talenta yang login. */
    private function own(Request $request, PortfolioItem $item): void
    {
        abort_unless($item->talent_profile_id === $request->user()->talentProfile?->id, 403);
    }
}
