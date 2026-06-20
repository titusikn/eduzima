<?php

namespace App\Notifications;

use App\Enums\SmsProvider;
use App\Models\SchoolAnnouncement;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolAnnouncementNotification extends Notification
{

    public function __construct(
        public SchoolAnnouncement $announcement,
        public ?SmsProvider $smsProvider = null,
        public bool $skipMail = false,
    ) {}

    /** @return list<string|class-string> */
    public function via(object $notifiable): array
    {
        $channels = [];

        if ($this->announcement->hasChannel('database')) {
            $channels[] = 'database';
        }

        if (! $this->skipMail && $this->announcement->hasChannel('mail') && $notifiable->email) {
            $channels[] = 'mail';
        }

        if ($this->announcement->hasChannel('sms') && $notifiable->routeNotificationForSms()) {
            $channels[] = SmsChannel::class;
        }

        if ($this->announcement->hasChannel('whatsapp') && $notifiable->routeNotificationForWhatsApp()) {
            $channels[] = WhatsAppChannel::class;
        }

        return $channels ?: ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->announcement->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->announcement->body);

        if ($this->announcement->type->value === 'event' && $this->announcement->event_starts_at) {
            $mail->line('**When:** '.$this->announcement->event_starts_at->format('l, M j, Y g:i A'));
            if ($this->announcement->event_location) {
                $mail->line('**Where:** '.$this->announcement->event_location);
            }
        }

        return $mail->salutation(config('app.name'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->announcement->title,
            'message' => \Illuminate\Support\Str::limit($this->announcement->body, 200),
            'category' => $this->announcement->type->value,
            'announcement_uuid' => $this->announcement->uuid,
            'event_starts_at' => $this->announcement->event_starts_at?->toIso8601String(),
            'event_location' => $this->announcement->event_location,
        ];
    }

    public function toSms(object $notifiable): string
    {
        $prefix = match ($this->announcement->type->value) {
            'pta' => '[PTA] ',
            'event' => '[Event] ',
            default => '',
        };

        $text = $prefix.$this->announcement->title.': '.\Illuminate\Support\Str::limit($this->announcement->body, 120);

        if ($this->announcement->event_starts_at) {
            $text .= ' | '.$this->announcement->event_starts_at->format('M j, g:i A');
        }

        return $text;
    }

    public function toWhatsApp(object $notifiable): string
    {
        return $this->toSms($notifiable);
    }
}
