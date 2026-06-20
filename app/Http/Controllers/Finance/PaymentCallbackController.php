<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;

class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentGatewayService $gateways)
    {
        $payment = match ($gateway) {
            'paystack' => $gateways->verifyPaystack($request->query('reference', '')),
            'flutterwave' => $gateways->verifyFlutterwave($request->query('transaction_id', '')),
            default => null,
        };

        if ($payment) {
            return redirect()
                ->route('parent.fees')
                ->with('status', 'Payment successful. Receipt: '.$payment->receipt_number);
        }

        return redirect()
            ->route('parent.fees')
            ->with('status', 'Payment could not be verified. Contact the school if you were charged.');
    }
}
