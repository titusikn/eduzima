<?php

namespace App\Services;

use App\Contracts\WhatsAppGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp Cloud API–ready gateway. Configure WHATSAPP_API_URL + token when ready.
 */
class HttpWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function send(string $to, string $message): array
    {
        $url = config('communications.whatsapp.api_url');
        $token = config('communications.whatsapp.api_token');
        $phoneId = config('communications.whatsapp.phone_number_id');

        if (! $url || ! $token) {
            throw new RuntimeException('WhatsApp API is not configured.');
        }

        $endpoint = $phoneId
            ? rtrim($url, '/')."/{$phoneId}/messages"
            : $url;

        $response = Http::withToken($token)
            ->post($endpoint, [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/\D+/', '', $to),
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

        if (! $response->successful()) {
            return ['ok' => false, 'error' => $response->json('error.message') ?? $response->body()];
        }

        $messages = $response->json('messages.0.id');

        return ['ok' => true, 'message_id' => $messages];
    }
}
