<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Services\PortalPaymentGatewayService;
use App\Portal\Services\PortalPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalPaymentCallbackController extends Controller
{
    public function __invoke(Request $request, string $gateway, PortalPaymentGatewayService $gateways, PortalPaymentService $payments): RedirectResponse
    {
        $payment = match ($gateway) {
            'paystack' => $gateways->verifyPaystack($request->query('reference', ''), $payments),
            'flutterwave' => $gateways->verifyFlutterwave($request->query('transaction_id', ''), $payments),
            'demo' => $gateways->completeDemo($request->query('reference', ''), $payments),
            default => null,
        };

        if ($payment?->isPaid()) {
            $isPast = $payment->plan?->product?->type->isPastQuestionsProduct() ?? false;
            session()->flash('status', $isPast
                ? 'Payment successful. Your past questions subscription is now active.'
                : 'Payment successful. You now have mock exam access.');

            return redirect()->route($isPast ? 'learn.jamb' : 'learn.mock-exams');
        }

        session()->flash('error', 'Payment could not be verified. Contact support if you were charged.');

        return redirect()->route('learn.billing');
    }
}
