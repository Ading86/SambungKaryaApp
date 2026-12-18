<?php

namespace App\Http\Controllers\Talent;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\BankAccountRequest;
use App\Models\BankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EarningsController extends Controller
{
    public function index(Request $request)
    {
        $tp = $request->user()->talentProfile;
        $payouts = $tp->payouts()->with('collaboration.project')->latest()->paginate(10);

        return view('talent.earnings', [
            'payouts' => $payouts, 'accounts' => $tp->bankAccounts()->latest()->get(), 'providers' => BankAccountRequest::PROVIDERS,
            'totals' => [
                'received' => (int) $tp->payouts()->where('status', PayoutStatus::Transferred->value)->sum('amount'),
                'pending' => (int) $tp->payouts()->whereIn('status', [PayoutStatus::Queued->value, PayoutStatus::Processing->value])->sum('amount'),
            ],
        ]);
    }

    public function storeAccount(BankAccountRequest $request): RedirectResponse
    {
        $tp = $request->user()->talentProfile;
        abort_if($tp->bankAccounts()->count() >= 3, 422, 'Maksimal 3 rekening.');
        $isFirst = ! $tp->bankAccounts()->exists();
        $tp->bankAccounts()->create($request->validated() + ['is_default' => $isFirst]); // account_number terenkripsi lewat cast

        return back()->with('success', 'Rekening tersimpan.');
    }

    public function makeDefault(Request $request, BankAccount $account): RedirectResponse
    {
        $tp = $request->user()->talentProfile;
        abort_unless($account->talent_profile_id === $tp->id, 403);
        $tp->bankAccounts()->update(['is_default' => false]);
        $account->update(['is_default' => true]);

        return back()->with('success', 'Rekening utama diganti.');
    }

    public function destroyAccount(Request $request, BankAccount $account): RedirectResponse
    {
        abort_unless($account->talent_profile_id === $request->user()->talentProfile->id, 403);
        $account->delete();

        return back()->with('success', 'Rekening dihapus.');
    }
}
