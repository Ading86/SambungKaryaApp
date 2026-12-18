<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    /** Endpoint publik. Keamanan = verifikasi signature_key, bukan sesi/CSRF. */
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $result = $payments->handleNotification($request->all());

        return match ($result) {
            'invalid_signature' => response()->json(['status' => 'invalid signature'], 403),
            'not_found' => response()->json(['status' => 'order not found'], 404),
            'amount_mismatch' => response()->json(['status' => 'amount mismatch'], 422),
            default => response()->json(['status' => 'ok', 'result' => $result]),
        };
    }
}
