<?php

namespace App\Notifications\Channels;

use App\Enums\DeliveryStatus;
use App\Models\CommunicationDelivery;
use App\Models\School;
use App\Services\CommunicationQuotaService;
use App\Services\SmsGatewayService;
use Illuminate\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class SmsChannel
{
    public function __construct(
        protected SmsGatewayService $sms,
        protected CommunicationQuotaService $quota,
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $phone = $notifiable->routeNotificationForSms();
        if (! $phone) {
            $this->logDelivery($notification, $notifiable, DeliveryStatus::Skipped, error: 'No phone number');

            return;
        }

        $school = $this->resolveSchool($notification);
        $message = $notification->toSms($notifiable);

        try {
            if ($school && $this->quota->usesPlatformSms($school)) {
                $this->quota->assertCanSend($school, 'sms_per_month');
            }

            $result = $this->sms->send($phone, $message, $notification->smsProvider ?? null, $school);

            if ($school && $this->quota->usesPlatformSms($school) && ($result['ok'] ?? false)) {
                $this->quota->recordPlatformSend($school, 'sms_per_month');
            }

            $this->logDelivery(
                $notification,
                $notifiable,
                ($result['ok'] ?? false) ? DeliveryStatus::Sent : DeliveryStatus::Failed,
                provider: $result['provider'] ?? null,
                messageId: $result['message_id'] ?? null,
                error: $result['error'] ?? null,
            );
        } catch (ValidationException $e) {
            $this->logDelivery($notification, $notifiable, DeliveryStatus::Failed, error: collect($e->errors())->flatten()->first());

            throw $e;
        } catch (\Throwable $e) {
            $this->logDelivery($notification, $notifiable, DeliveryStatus::Failed, error: $e->getMessage());
        }
    }

    protected function resolveSchool(Notification $notification): ?School
    {
        if (! property_exists($notification, 'announcement') || ! $notification->announcement) {
            return null;
        }

        return School::query()->find($notification->announcement->school_id);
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
                'channel' => 'sms',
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
