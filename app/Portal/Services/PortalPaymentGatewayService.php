<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalPaymentGateway;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalUser;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PortalPaymentGatewayService
{
    /**
     * @return list<PortalPaymentGateway>
     */
    public function availableGateways(): array
    {
        $gateways = [];

        if (config('cbt_portal.payment.paystack_enabled') && config('cbt_portal.payment.paystack_secret_key')) {
            $gateways[] = PortalPaymentGateway::Paystack;
        }

        if (config('cbt_portal.payment.flutterwave_enabled') && config('cbt_portal.payment.flutterwave_secret_key')) {
            $gateways[] = PortalPaymentGateway::Flutterwave;
        }

        if ($gateways === [] && config('cbt_portal.payment.demo_checkout_enabled')) {
            $gateways[] = PortalPaymentGateway::Demo;
        }

        return $gateways;
    }

    public function defaultGateway(): ?PortalPaymentGateway
    {
        return $this->availableGateways()[0] ?? null;
    }

    /**
     * @return array{gateway: string, authorization_url: string, reference: string}
     */
    public function initialize(PortalPayment $payment, PortalUser $user, PortalPaymentGateway $gateway): array
    {
        return match ($gateway) {
            PortalPaymentGateway::Paystack => $this->initializePaystack($payment, $user),
            PortalPaymentGateway::Flutterwave => $this->initializeFlutterwave($payment, $user),
            PortalPaymentGateway::Demo => $this->initializeDemo($payment),
        };
    }

    protected function initializeDemo(PortalPayment $payment): array
    {
        return [
            'gateway' => 'demo',
            'authorization_url' => route('learn.payments.callback', [
                'gateway' => 'demo',
                'reference' => $payment->reference,
            ]),
            'reference' => $payment->reference,
        ];
    }

    protected function initializePaystack(PortalPayment $payment, PortalUser $user): array
    {
        $secret = config('cbt_portal.payment.paystack_secret_key');
        $amountKobo = (int) round((float) $payment->amount * 100);

        $response = Http::withToken($secret)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $user->email,
                'amount' => $amountKobo,
                'currency' => $payment->currency,
                'reference' => $payment->reference,
                'callback_url' => route('learn.payments.callback', ['gateway' => 'paystack']),
                'metadata' => [
                    'portal_payment_uuid' => $payment->uuid,
                    'user_id' => $user->id,
                ],
            ]);

        if (! $response->successful() || $response->json('status') !== true) {
            throw new RuntimeException($response->json('message') ?? 'Paystack initialization failed.');
        }

        $data = $response->json('data');

        return [
            'gateway' => 'paystack',
            'authorization_url' => $data['authorization_url'],
            'reference' => $data['reference'] ?? $payment->reference,
        ];
    }

    protected function initializeFlutterwave(PortalPayment $payment, PortalUser $user): array
    {
        $secret = config('cbt_portal.payment.flutterwave_secret_key');

        $response = Http::withToken($secret)
            ->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref' => $payment->reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'redirect_url' => route('learn.payments.callback', ['gateway' => 'flutterwave']),
                'customer' => [
                    'email' => $user->email,
                    'name' => $user->name,
                ],
                'meta' => [
                    'portal_payment_uuid' => $payment->uuid,
                    'user_id' => $user->id,
                ],
            ]);

        if (! $response->successful() || $response->json('status') !== 'success') {
            throw new RuntimeException($response->json('message') ?? 'Flutterwave initialization failed.');
        }

        return [
            'gateway' => 'flutterwave',
            'authorization_url' => $response->json('data.link'),
            'reference' => $payment->reference,
        ];
    }

    public function verifyPaystack(string $reference, PortalPaymentService $payments): ?PortalPayment
    {
        $response = Http::withToken(config('cbt_portal.payment.paystack_secret_key'))
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        if (! $response->successful() || $response->json('data.status') !== 'success') {
            $payment = $payments->findByReference($reference);
            if ($payment) {
                $payments->markFailed($payment, ['paystack' => $response->json()]);
            }

            return null;
        }

        $payment = $payments->findByReference($reference);

        if (! $payment) {
            return null;
        }

        return $payments->completePayment($payment, ['paystack' => $response->json('data')]);
    }

    public function verifyFlutterwave(string $transactionId, PortalPaymentService $payments): ?PortalPayment
    {
        $response = Http::withToken(config('cbt_portal.payment.flutterwave_secret_key'))
            ->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

        if (! $response->successful() || $response->json('data.status') !== 'successful') {
            return null;
        }

        $txRef = $response->json('data.tx_ref');
        $payment = $payments->findByReference($txRef);

        if (! $payment) {
            return null;
        }

        return $payments->completePayment($payment, ['flutterwave' => $response->json('data')]);
    }

    public function completeDemo(string $reference, PortalPaymentService $payments): ?PortalPayment
    {
        if (! config('cbt_portal.payment.demo_checkout_enabled')) {
            return null;
        }

        $payment = $payments->findByReference($reference);

        if (! $payment) {
            return null;
        }

        return $payments->completePayment($payment, [
            'demo' => true,
            'completed_at' => now()->toIso8601String(),
        ]);
    }

    public function verifyPaystackWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = config('cbt_portal.payment.paystack_secret_key');

        if (! $secret || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }
}
