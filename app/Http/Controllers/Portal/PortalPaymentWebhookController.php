<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Services\PortalPaymentGatewayService;
use App\Portal\Services\PortalPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortalPaymentWebhookController extends Controller
{
    public function paystack(Request $request, PortalPaymentGatewayService $gateways, PortalPaymentService $payments): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('x-paystack-signature');

        if (! $gateways->verifyPaystackWebhookSignature($payload, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $data = $request->input('data', []);
        $reference = $data['reference'] ?? $request->input('reference');

        if ($reference) {
            $gateways->verifyPaystack($reference, $payments);
        }

        return response()->json(['status' => 'ok']);
    }

    public function flutterwave(Request $request, PortalPaymentGatewayService $gateways, PortalPaymentService $payments): JsonResponse
    {
        $secret = config('cbt_portal.payment.flutterwave_secret_key');
        $signature = $request->header('verif-hash');

        if ($secret && $signature !== $secret) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $transactionId = $request->input('data.id') ?? $request->input('id');

        if ($transactionId) {
            $gateways->verifyFlutterwave((string) $transactionId, $payments);
        }

        return response()->json(['status' => 'ok']);
    }
}
