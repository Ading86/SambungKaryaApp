<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\TalentProfile;

class PublicProfileController extends Controller
{
    public function show(string $username)
    {
        $t = TalentProfile::where('username', $username)->with(['user', 'category', 'region'])->firstOrFail();
        abort_if($t->user->isSuspended(), 404);

        $reviews = Review::visible()->where('reviewee_id', $t->user_id)->with('reviewer.umkmProfile')->latest()->limit(10)->get();

        return view('talent.public', [
            't' => $t, 'reviews' => $reviews,
            'items' => $t->portfolioItems()->with('media')->get(),
            'avg' => Review::visible()->where('reviewee_id', $t->user_id)->avg('rating'),
            'count' => Review::visible()->where('reviewee_id', $t->user_id)->count(),
        ]);
    }
}
