<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\CollaborationStatus as S;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Collaboration;
use App\Models\Review;
use App\Models\Setting;
use App\Services\CollaborationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CollaborationController extends Controller
{
    public function __construct(private CollaborationService $service) {}

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'berjalan');
        $q = Collaboration::whereHas('project', fn ($p) => $p->where('umkm_profile_id', $request->user()->umkmProfile->id))
            ->with(['project.category', 'talentProfile.user']);

        $collabs = match ($tab) {
            'tindakan' => $q->whereIn('status', [S::Submitted->value, S::AwaitingPayment->value]),
            'selesai' => $q->whereIn('status', [S::Completed->value, S::Cancelled->value]),
            default => $q->whereNotIn('status', [S::Completed->value, S::Cancelled->value]),
        };

        return view('umkm.collaborations.index', ['collabs' => $collabs->latest()->paginate(10)->withQueryString(), 'tab' => $tab]);
    }

    public function show(Collaboration $collaboration)
    {
        Gate::authorize('viewUmkm', $collaboration);
        $collaboration->load(['project.category', 'talentProfile.user', 'submissions', 'payment', 'review', 'issueReports']);

        return view('umkm.collaborations.show', ['c' => $collaboration, 'maxRevisions' => Setting::int('max_revisions', 2)]);
    }

    public function complete(Request $request, Collaboration $collaboration): RedirectResponse
    {
        Gate::authorize('decide', $collaboration);

        return $this->run(fn () => $this->service->complete($collaboration, $request->user()), 'Hasil kerja diterima. Dana dicairkan ke talenta. Terima kasih!');
    }

    public function revision(Request $request, Collaboration $collaboration): RedirectResponse
    {
        Gate::authorize('decide', $collaboration);
        $data = $request->validate(['note' => ['required', 'string', 'min:10', 'max:2000']], [], ['note' => 'catatan revisi']);

        return $this->run(fn () => $this->service->requestRevision($collaboration, $request->user(), $data['note']), 'Permintaan revisi terkirim ke talenta.');
    }

    public function review(Request $request, Collaboration $collaboration): RedirectResponse
    {
        Gate::authorize('review', $collaboration);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['nullable', 'string', 'max:500']], [], ['rating' => 'rating', 'body' => 'ulasan']);

        $review = Review::create([
            'collaboration_id' => $collaboration->id, 'reviewer_id' => $request->user()->id,
            'reviewee_id' => $collaboration->talentProfile->user_id, 'rating' => $data['rating'], 'body' => $data['body'] ?? null,
        ]);
        ActivityLog::record('review.created', $review, $request->user()->id);

        return back()->with('success', 'Terima kasih atas ulasan Anda.');
    }

    private function run(\Closure $fn, string $ok): RedirectResponse
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', $ok);
    }
}
