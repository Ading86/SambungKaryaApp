<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\ProfileRequest;
use App\Models\Category;
use App\Models\Region;
use App\Services\ProfileCompletenessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit(Request $request, ProfileCompletenessService $completeness)
    {
        $profile = $request->user()->talentProfile;

        return view('talent.profile', [
            'profile' => $profile, 'categories' => Category::active()->orderBy('id')->get(), 'regions' => Region::active()->orderBy('name')->get(),
            'check' => $completeness->check($profile, $request->user()),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $this->persist($request);

        return redirect()->route('talent.profile')->with('success', 'Profil tersimpan.');
    }

    /** Dipakai juga oleh onboarding. */
    public static function persistFor(ProfileRequest $request): void
    {
        (new self)->persist($request);
    }

    private function persist(ProfileRequest $request): void
    {
        $profile = $request->user()->talentProfile;
        $data = $request->safe()->except(['avatar', 'social_links']);

        if ($request->has('social_links')) {
            $data['social_links'] = array_filter($request->input('social_links', []));
        }
        $profile->fill($data)->save();

        if ($request->hasFile('avatar')) {
            $user = $request->user();
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->forceFill(['avatar_path' => $request->file('avatar')->store('avatars', 'public')])->save();
        }
        if ($request->filled('display_name')) {
            $request->user()->forceFill(['name' => $request->input('display_name')])->save();
        }
    }
}
