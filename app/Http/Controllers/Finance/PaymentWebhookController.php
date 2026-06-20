<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentWebhookController extends Controller
{
    public function paystack(Request $request, PaymentGatewayService $gateways): Response
    {
        $reference = $request->input('data.reference') ?? $request->input('reference');

        if ($reference) {
            $gateways->verifyPaystack($reference);
        }

        return response()->json(['status' => 'ok']);
    }

    public function flutterwave(Request $request, PaymentGatewayService $gateways): Response
    {
        $transactionId = $request->input('data.id') ?? $request->input('id');

        if ($transactionId) {
            $gateways->verifyFlutterwave((string) $transactionId);
        }

        return response()->json(['status' => 'ok']);
    }
}
