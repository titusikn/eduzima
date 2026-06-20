<?php

namespace App\Notifications\Channels;

use App\Contracts\WhatsAppGatewayInterface;
use App\Enums\DeliveryStatus;
use App\Models\CommunicationDelivery;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    public function __construct(
        protected WhatsAppGatewayInterface $whatsapp,
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $phone = $notifiable->routeNotificationForWhatsApp();
        if (! $phone) {
            $this->logDelivery($notification, $notifiable, DeliveryStatus::Skipped, error: 'No phone');

            return;
        }

        $message = $notification->toWhatsApp($notifiable);

        try {
            $result = $this->whatsapp->send($phone, $message);
            $this->logDelivery(
                $notification,
                $notifiable,
                ($result['ok'] ?? false) ? DeliveryStatus::Sent : DeliveryStatus::Failed,
                provider: config('communications.whatsapp.provider'),
                messageId: $result['message_id'] ?? null,
                error: $result['error'] ?? null,
            );
        } catch (\Throwable $e) {
            $this->logDelivery($notification, $notifiable, DeliveryStatus::Failed, error: $e->getMessage());
        }
    }

    protected function logDelivery(
        Notification $notification,
        object $notifiable,
        DeliveryStatus $status,
        ?string $provider = null,
        ?string $messageId = null,
        ?string $error = null,
    ): void {
        if (! property_exists($notification, 'announcement') || ! $notification->announcement) {
            return;
        }

        CommunicationDelivery::updateOrCreate(
            [
                'school_announcement_id' => $notification->announcement->id,
                'user_id' => $notifiable->id,
                'channel' => 'whatsapp',
            ],
            [
                'status' => $status,
                'provider' => $provider,
                'provider_message_id' => $messageId,
                'error' => $error,
                'sent_at' => $status === DeliveryStatus::Sent ? now() : null,
            ],
        );
    }
}
