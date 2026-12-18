<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\PortfolioRequest;
use App\Http\Requests\Talent\ProfileRequest;
use App\Models\Category;
use App\Models\Region;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function show(Request $request, int $step = 1)
    {
        $step = max(1, min(4, $step));
        $profile = $request->user()->talentProfile;

        return view('talent.onboarding', [
            'step' => $step, 'profile' => $profile,
            'categories' => Category::active()->orderBy('id')->get(), 'regions' => Region::active()->orderBy('name')->get(),
            'portfolioCount' => $profile->portfolioItems()->count(),
        ]);
    }

    public function saveProfile(ProfileRequest $request, int $step): RedirectResponse
    {
        ProfileController::persistFor($request);

        return $this->next($request, $step);
    }

    public function savePortfolio(PortfolioRequest $request, PortfolioService $service): RedirectResponse
    {
        if (! $request->hasFile('images') && ! $request->hasFile('pdf') && ! $request->filled('video_link')) {
            return back()->withInput()->withErrors(['images' => 'Unggah minimal satu gambar, PDF, atau tautan video.']);
        }
        $service->store($request->user()->talentProfile, $request->validated(), $request->file('images', []), $request->file('pdf'), $request->input('video_link'));

        return $this->next($request, 3);
    }

    public function skip(Request $request, int $step): RedirectResponse
    {
        return $this->next($request, $step);
    }

    public function finish(Request $request): RedirectResponse
    {
        $request->user()->talentProfile->forceFill(['onboarded_at' => now()])->save();

        return redirect()->route('talent.explore')->with('success', 'Selamat datang! Anda bisa menjelajahi proyek sekarang.');
    }

    private function next(Request $request, int $step): RedirectResponse
    {
        return $step >= 4 ? $this->finish($request) : redirect()->route('talent.onboarding', ['step' => $step + 1]);
    }
}
