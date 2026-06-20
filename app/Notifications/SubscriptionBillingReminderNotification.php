<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionBillingReminderNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $type,
        public ?string $invoiceUuid = null,
        public ?string $paymentMethod = null,
        public ?int $daysRemaining = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->email) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message);

        if ($this->daysRemaining !== null) {
            $mail->line('Days remaining on your current subscription: **'.$this->daysRemaining.'**');
        }

        $mail->action(
            $this->invoiceUuid ? 'View invoice & pay' : 'Open billing',
            $this->resolvedActionUrl(),
        );

        return $mail->salutation(config('app.name'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => 'billing',
            'type' => $this->type,
            'action_route' => $this->invoiceUuid ? 'admin.billing.checkout' : 'admin.billing',
            'action_route_params' => $this->invoiceUuid ? ['invoiceUuid' => $this->invoiceUuid] : [],
            'action_query' => $this->paymentMethod ? ['method' => $this->paymentMethod] : [],
            'invoice_uuid' => $this->invoiceUuid,
            'payment_method' => $this->paymentMethod,
            'days_remaining' => $this->daysRemaining,
        ];
    }

    protected function resolvedActionUrl(): string
    {
        if ($this->invoiceUuid) {
            $url = route('admin.billing.checkout', ['invoiceUuid' => $this->invoiceUuid]);
            if ($this->paymentMethod) {
                $url .= '?method='.urlencode($this->paymentMethod);
            }

            return $url;
        }

        return route('admin.billing');
    }
}
