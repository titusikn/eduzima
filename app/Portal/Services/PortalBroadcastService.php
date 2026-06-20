<?php

namespace App\Portal\Services;

use App\Mail\PortalBroadcastMailable;
use App\Portal\Enums\PortalBroadcastAudience;
use App\Portal\Enums\PortalCommunityNotificationType;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalBroadcast;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class PortalBroadcastService
{
    public function __construct(private readonly PortalCommunityService $community) {}

    /**
     * Build the recipient query for a given audience.
     */
    public function recipientsQuery(PortalBroadcastAudience $audience): Builder
    {
        $query = PortalUser::query();

        return match ($audience) {
            PortalBroadcastAudience::AllUsers => $query,
            PortalBroadcastAudience::Students => $query->where('role', PortalUserRole::Student->value),
            PortalBroadcastAudience::ActiveStudents => $query
                ->where('role', PortalUserRole::Student->value)
                ->where('status', PortalUserStatus::Active->value),
            PortalBroadcastAudience::Staff => $query->whereIn('role', [
                PortalUserRole::SuperAdmin->value,
                PortalUserRole::CbtAdministrator->value,
            ]),
        };
    }

    /**
     * Recipients with a deliverable email address.
     */
    public function emailRecipientsQuery(PortalBroadcastAudience $audience): Builder
    {
        return $this->recipientsQuery($audience)
            ->whereNotNull('email')
            ->where('email', '!=', '');
    }

    public function recipientCount(PortalBroadcastAudience $audience): int
    {
        return $this->recipientsQuery($audience)->count();
    }

    public function emailRecipientCount(PortalBroadcastAudience $audience): int
    {
        return $this->emailRecipientsQuery($audience)
            ->get(['email'])
            ->filter(fn (PortalUser $user) => $this->hasDeliverableEmail($user->email))
            ->count();
    }

    /**
     * Send a broadcast via in-app notifications, email, or both.
     */
    public function send(
        PortalUser $sender,
        PortalBroadcastAudience $audience,
        string $title,
        string $body,
        ?string $link = null,
        bool $notifyInApp = true,
        bool $notifyEmail = false,
    ): PortalBroadcast {
        if (! $notifyInApp && ! $notifyEmail) {
            throw new RuntimeException('Select at least one delivery channel.');
        }

        $actionUrl = $link ?: route('learn.dashboard');

        $broadcast = PortalBroadcast::query()->create([
            'sender_id' => $sender->id,
            'audience' => $audience,
            'title' => $title,
            'body' => $body,
            'link' => $link ?: null,
            'notify_in_app' => $notifyInApp,
            'notify_email' => $notifyEmail,
            'recipients_count' => 0,
            'emails_queued_count' => 0,
            'sent_at' => now(),
        ]);

        if ($notifyEmail) {
            set_time_limit(max(120, (int) ini_get('max_execution_time')));
        }

        $notificationsDelivered = 0;
        $emailsSent = 0;

        $columns = ['id', 'name', 'email'];

        $this->recipientsQuery($audience)
            ->select($columns)
            ->chunkById(500, function ($recipients) use (
                $sender,
                $title,
                $body,
                $actionUrl,
                $notifyInApp,
                $notifyEmail,
                &$notificationsDelivered,
                &$emailsSent,
            ) {
                foreach ($recipients as $recipient) {
                    if ($recipient->id === $sender->id) {
                        continue;
                    }

                    if ($notifyInApp) {
                        $this->community->pushNotification(
                            $recipient->id,
                            $sender,
                            PortalCommunityNotificationType::Announcement,
                            $title,
                            $body,
                            $actionUrl,
                        );

                        $notificationsDelivered++;
                    }

                    if ($notifyEmail && $this->hasDeliverableEmail($recipient->email)) {
                        if ($this->deliverEmail($recipient, $title, $body, $actionUrl)) {
                            $emailsSent++;
                        }
                    }
                }
            });

        $broadcast->update([
            'recipients_count' => $notificationsDelivered,
            'emails_queued_count' => $emailsSent,
        ]);

        return $broadcast->fresh();
    }

    protected function deliverEmail(PortalUser $recipient, string $title, string $body, string $actionUrl): bool
    {
        try {
            Mail::to($recipient->email)->send(new PortalBroadcastMailable(
                $title,
                $body,
                $recipient->name,
                $actionUrl,
            ));

            return true;
        } catch (Throwable $e) {
            Log::warning('Portal broadcast email failed', [
                'email' => $recipient->email,
                'user_id' => $recipient->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function hasDeliverableEmail(?string $email): bool
    {
        if (! filled($email)) {
            return false;
        }

        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function history(int $perPage = 10): LengthAwarePaginator
    {
        return PortalBroadcast::query()
            ->with('sender')
            ->latest('sent_at')
            ->paginate($perPage);
    }

    /**
     * @return list<array{value: string, label: string, description: string, count: int, email_count: int}>
     */
    public function audienceOptions(): array
    {
        return collect(PortalBroadcastAudience::cases())
            ->map(fn (PortalBroadcastAudience $a) => [
                'value' => $a->value,
                'label' => $a->label(),
                'description' => $a->description(),
                'count' => $this->recipientCount($a),
                'email_count' => $this->emailRecipientCount($a),
            ])
            ->all();
    }
}
