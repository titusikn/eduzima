<?php

namespace App\Contracts;

interface WhatsAppGatewayInterface
{
    /**
     * @return array{ok: bool, message_id?: string, error?: string}
     */
    public function send(string $to, string $message): array;
}
