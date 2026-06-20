<?php

namespace App\Services;

use App\Enums\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymentGatewayService
{
    public function __construct(
        protected FinanceService $finance,
    ) {}

    public function availableGateways(?School $school = null): array
    {
        if ($school !== null && ! $this->schoolFeeOnlinePaymentsEnabled()) {
            return [];
        }

        $gateways = [];

        if (config('finance.paystack.enabled') && config('finance.paystack.secret_key')) {
            $gateways[] = PaymentGateway::Paystack;
        }

        if (config('finance.flutterwave.enabled') && config('finance.flutterwave.secret_key')) {
            $gateways[] = PaymentGateway::Flutterwave;
        }

        return $gateways;
    }

    public function schoolFeeOnlinePaymentsEnabled(): bool
    {
        return (bool) config('finance.school_fee_online_payments', false);
    }

    public function initialize(School $school, Fee $fee, PaymentGateway $gateway, float $amount, User $payer): array
    {
        $method = match ($gateway) {
            PaymentGateway::Paystack => PaymentMethod::Paystack,
            PaymentGateway::Flutterwave => PaymentMethod::Flutterwave,
        };

        $payment = $this->finance->createPendingOnlinePayment($school, $fee, $method, $amount, $payer);

        return match ($gateway) {
            PaymentGateway::Paystack => $this->initializePaystack($school, $fee, $payment, $payer),
            PaymentGateway::Flutterwave => $this->initializeFlutterwave($school, $fee, $payment, $payer),
        };
    }

    protected function initializePaystack(School $school, Fee $fee, Payment $payment, User $payer): array
    {
        $secret = config('finance.paystack.secret_key');
        $amountKobo = (int) round($payment->amount * 100);

        $response = Http::withToken($secret)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $payer->email,
                'amount' => $amountKobo,
                'currency' => config('finance.currency', 'NGN'),
                'reference' => $payment->transaction_id,
                'callback_url' => route('payments.callback', ['gateway' => 'paystack']),
                'metadata' => [
                    'payment_uuid' => $payment->uuid,
                    'fee_uuid' => $fee->uuid,
                    'school_id' => $school->id,
                ],
            ]);

        if (! $response->successful() || ! ($response->json('status') === true)) {
            throw new RuntimeException($response->json('message') ?? 'Paystack initialization failed.');
        }

        $data = $response->json('data');
        $payment->update(['gateway_reference' => $data['reference'] ?? $payment->transaction_id]);

        return [
            'gateway' => 'paystack',
            'authorization_url' => $data['authorization_url'],
            'reference' => $data['reference'],
        ];
    }

    protected function initializeFlutterwave(School $school, Fee $fee, Payment $payment, User $payer): array
    {
        $secret = config('finance.flutterwave.secret_key');
        $txRef = $payment->transaction_id;

        $response = Http::withToken($secret)
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $txRef,
                'amount' => $payment->amount,
                'currency' => config('finance.currency', 'NGN'),
                'redirect_url' => route('payments.callback', ['gateway' => 'flutterwave']),
                'customer' => [
                    'email' => $payer->email,
                    'name' => $payer->name,
                ],
                'meta' => [
                    'payment_uuid' => $payment->uuid,
                    'fee_uuid' => $fee->uuid,
                    'school_id' => $school->id,
                ],
            ]);

        if (! $response->successful() || $response->json('status') !== 'success') {
            throw new RuntimeException($response->json('message') ?? 'Flutterwave initialization failed.');
        }

        $data = $response->json('data');
        $payment->update(['gateway_reference' => $txRef]);

        return [
            'gateway' => 'flutterwave',
            'authorization_url' => $data['link'],
            'reference' => $txRef,
        ];
    }

    public function verifyPaystack(string $reference): ?Payment
    {
        $response = Http::withToken(config('finance.paystack.secret_key'))
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        if (! $response->successful() || $response->json('data.status') !== 'success') {
            return null;
        }

        $payment = Payment::withoutGlobalScopes()
            ->where('gateway_reference', $reference)
            ->orWhere('transaction_id', $reference)
            ->first();

        if (! $payment) {
            return null;
        }

        return $this->finance->completeOnlinePayment($payment, ['paystack' => $response->json('data')]);
    }

    public function verifyFlutterwave(string $transactionId): ?Payment
    {
        $response = Http::withToken(config('finance.flutterwave.secret_key'))
            ->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

        if (! $response->successful() || $response->json('data.status') !== 'successful') {
            return null;
        }

        $txRef = $response->json('data.tx_ref');
        $payment = Payment::withoutGlobalScopes()
            ->where('transaction_id', $txRef)
            ->orWhere('gateway_reference', $txRef)
            ->first();

        if (! $payment) {
            return null;
        }

        return $this->finance->completeOnlinePayment($payment, ['flutterwave' => $response->json('data')]);
    }
}
