<?php

namespace App\Services;

use App\Contracts\WhatsAppGatewayInterface;
use Illuminate\Support\Facades\Log;

class LogWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function send(string $to, string $message): array
    {
        Log::info('WhatsApp (log driver)', ['to' => $to, 'message' => $message]);

        return ['ok' => true, 'message_id' => 'wa-log-'.uniqid()];
    }
}
