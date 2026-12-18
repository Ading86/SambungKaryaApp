<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $service) {}

    public function index(Request $request)
    {
        $profileId = $request->user()->umkmProfile->id;
        $base = fn ($q) => $q->whereHas('project', fn ($p) => $p->where('umkm_profile_id', $profileId));

        return view('umkm.payments.index', [
            'toPay' => Collaboration::tap($base)->where('status', 'awaiting_payment')->with(['project', 'talentProfile'])->get(),
            'payments' => Payment::whereHas('collaboration', $base)->with('collaboration.project', 'collaboration.talentProfile')->latest()->paginate(10),
        ]);
    }

    public function checkout(Request $request, Collaboration $collaboration)
    {
        Gate::authorize('pay', $collaboration);

        try {
            $payment = $this->service->checkout($collaboration, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('umkm.payments.index')->with('error', collect($e->errors())->flatten()->first());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('umkm.payments.index')->with('error', 'Pembayaran belum bisa dimulai. Silakan coba lagi sebentar lagi.');
        }

        return view('umkm.payments.checkout', [
            'c' => $collaboration->load('project', 'talentProfile'), 'payment' => $payment,
            'clientKey' => config('services.midtrans.client_key'), 'production' => config('services.midtrans.is_production'),
            'canSimulate' => app()->environment('local')
                && config('services.midtrans.simulation_enabled')
                && ! config('services.midtrans.is_production'),
        ]);
    }

    /** Status dibaca dari database (yang diisi webhook), BUKAN dari redirect browser. */
    public function status(Collaboration $collaboration): JsonResponse
    {
        Gate::authorize('viewUmkm', $collaboration);

        return response()->json(['status' => $collaboration->fresh()->status->value, 'paid' => $collaboration->payments()->where('status', PaymentStatus::Paid->value)->exists()]);
    }

    /** Hanya lingkungan lokal: mensimulasikan notifikasi settlement bertanda tangan agar demo bisa dijalankan tanpa ngrok. */
    public function simulate(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(
            app()->environment('local')
                && config('services.midtrans.simulation_enabled')
                && ! config('services.midtrans.is_production'),
            404
        );
        Gate::authorize('pay', $payment->collaboration);

        $payload = ['order_id' => $payment->order_id, 'status_code' => '200', 'gross_amount' => number_format($payment->gross_amount, 2, '.', ''),
            'transaction_status' => 'settlement', 'payment_type' => 'qris', 'transaction_id' => 'sim-'.uniqid(), 'fraud_status' => 'accept'];
        $payload['signature_key'] = PaymentService::signature($payload['order_id'], $payload['status_code'], $payload['gross_amount'], (string) config('services.midtrans.server_key'));
        $this->service->handleNotification($payload);

        return redirect()->route('umkm.collaborations.show', $payment->collaboration)->with('success', 'Simulasi pembayaran berhasil (khusus lokal).');
    }

    public function invoice(Payment $payment)
    {
        Gate::authorize('viewUmkm', $payment->collaboration);
        abort_unless($payment->status === PaymentStatus::Paid, 404);

        return view('umkm.payments.invoice', ['p' => $payment->load('collaboration.project.umkmProfile', 'collaboration.talentProfile')]);
    }
}
