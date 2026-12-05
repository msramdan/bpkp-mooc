<?php

namespace App\Http\Controllers;

use App\Services\Payments\InvalidCallbackException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Endpoint webhook payment gateway (tanpa login & CSRF; diamankan tanda tangan HMAC). */
class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $setting = $payments->setting();
        if (! $setting->is_enabled || $setting->mode === 'simulator') {
            return response()->json(['ok' => false, 'message' => 'Payment gateway tidak aktif.'], 503);
        }

        try {
            $notification = $payments->gateway($setting)->parseCallback($request, $setting);
        } catch (InvalidCallbackException $e) {
            Log::warning('Payment callback rejected', ['ip' => $request->ip(), 'reason' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => $e->getMessage()], 401);
        }

        $order = $payments->applyNotification($notification);
        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Invoice tidak dikenal.'], 404);
        }

        return response()->json(['ok' => true, 'invoice' => $order->invoice, 'status' => $order->status]);
    }
}
