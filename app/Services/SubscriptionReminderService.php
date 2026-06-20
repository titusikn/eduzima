<?php

namespace App\Services;

use App\Enums\PlatformInvoiceStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformInvoice;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionBillingReminderNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class SubscriptionReminderService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SchedulerMessageTemplateService $messageTemplates,
    ) {}

    /** @return Collection<int, User> */
    public function schoolAdmins(School $school): Collection
    {
        return User::query()
            ->where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::SchoolAdmin->value))
            ->get();
    }

    public function remindInvoice(PlatformInvoice $invoice): int
    {
        if ($invoice->status !== PlatformInvoiceStatus::Pending) {
            throw ValidationException::withMessages([
                'invoice' => ['Only pending (unpaid) invoices can be reminded.'],
            ]);
        }

        $invoice->loadMissing('school');
        $school = $invoice->school;
        if (! $school) {
            throw ValidationException::withMessages([
                'invoice' => ['Invoice is not linked to a school.'],
            ]);
        }

        $admins = $this->schoolAdmins($school);
        if ($admins->isEmpty()) {
            throw ValidationException::withMessages([
                'invoice' => ['No school admin users found for this tenant.'],
            ]);
        }

        $notification = $this->unpaidInvoiceNotification($invoice, $school);
        $sent = $this->notifyAdmins($admins, $notification);

        $meta = $invoice->meta ?? [];
        $meta['last_reminded_at'] = now()->toIso8601String();
        $invoice->update(['meta' => $meta]);

        return $sent;
    }

    /**
     * @return array{schools: int, unpaid: int, expiring: int}
     */
    public function sendAutomaticReminders(?string $slot = null): array
    {
        $slot ??= $this->currentSlot();
        $expiryDays = (int) config('saas.subscription_expiry_reminder_days', 15);
        $stats = ['schools' => 0, 'unpaid' => 0, 'expiring' => 0];

        $schoolIds = collect();

        PlatformInvoice::query()
            ->where('status', PlatformInvoiceStatus::Pending)
            ->select('school_id')
            ->distinct()
            ->pluck('school_id')
            ->each(fn ($id) => $schoolIds->push($id));

        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', now())
            ->where('ends_at', '<=', now()->addDays($expiryDays))
            ->select('school_id')
            ->distinct()
            ->pluck('school_id')
            ->each(fn ($id) => $schoolIds->push($id));

        foreach ($schoolIds->unique()->filter() as $schoolId) {
            $school = School::query()->find($schoolId);
            if (! $school) {
                continue;
            }

            $admins = $this->schoolAdmins($school);
            if ($admins->isEmpty()) {
                continue;
            }

            $stats['schools']++;

            $pendingInvoices = PlatformInvoice::query()
                ->where('school_id', $school->id)
                ->where('status', PlatformInvoiceStatus::Pending)
                ->latest()
                ->get();

            if ($pendingInvoices->isNotEmpty() && $this->shouldSendAutomatic($school->id, $slot, 'unpaid')) {
                $notification = $this->unpaidInvoicesSummaryNotification($school, $pendingInvoices);
                $this->notifyAdmins($admins, $notification);
                $stats['unpaid']++;
            }

            $subscription = $this->subscriptions->resolveSubscription($school);
            if ($this->subscriptionExpiringSoon($subscription, $expiryDays)
                && $this->shouldSendAutomatic($school->id, $slot, 'expiring')) {
                $daysRemaining = (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false);
                $notification = $this->subscriptionExpiringNotification($school, $subscription, max(0, $daysRemaining));
                $this->notifyAdmins($admins, $notification);
                $stats['expiring']++;
            }
        }

        return $stats;
    }

    /**
     * @return array{
     *     pending_invoices: \Illuminate\Support\Collection<int, PlatformInvoice>,
     *     subscription: ?Subscription,
     *     days_until_expiry: ?int,
     *     expiring_soon: bool
     * }
     */
    public function billingAlertsForSchool(?School $school): array
    {
        if (! $school) {
            return [
                'pending_invoices' => collect(),
                'subscription' => null,
                'days_until_expiry' => null,
                'expiring_soon' => false,
            ];
        }

        $expiryDays = (int) config('saas.subscription_expiry_reminder_days', 15);
        $pendingInvoices = PlatformInvoice::query()
            ->where('school_id', $school->id)
            ->where('status', PlatformInvoiceStatus::Pending)
            ->latest()
            ->limit(5)
            ->get();

        $subscription = $this->subscriptions->resolveSubscription($school);
        $daysUntilExpiry = null;
        $expiringSoon = false;

        if ($this->subscriptionExpiringSoon($subscription, $expiryDays)) {
            $daysUntilExpiry = (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false);
            $expiringSoon = true;
        }

        return [
            'pending_invoices' => $pendingInvoices,
            'subscription' => $subscription,
            'days_until_expiry' => $daysUntilExpiry !== null ? max(0, $daysUntilExpiry) : null,
            'expiring_soon' => $expiringSoon,
        ];
    }

    protected function subscriptionExpiringSoon(?Subscription $subscription, int $withinDays): bool
    {
        if (! $subscription || $subscription->status !== SubscriptionStatus::Active) {
            return false;
        }

        if (! $subscription->ends_at || $subscription->ends_at->isPast()) {
            return false;
        }

        return $subscription->ends_at->lte(now()->addDays($withinDays));
    }

    protected function unpaidInvoiceNotification(PlatformInvoice $invoice, School $school): SubscriptionBillingReminderNotification
    {
        $content = $this->messageTemplates->billingUnpaidSingle($invoice, $school);

        return new SubscriptionBillingReminderNotification(
            title: $content['title'],
            message: $content['message'],
            type: 'unpaid_invoice',
            invoiceUuid: $invoice->uuid,
            paymentMethod: $invoice->meta['payment_method'] ?? null,
        );
    }

    /** @param Collection<int, PlatformInvoice> $invoices */
    protected function unpaidInvoicesSummaryNotification(School $school, Collection $invoices): SubscriptionBillingReminderNotification
    {
        $content = $this->messageTemplates->billingUnpaidMultiple($school, $invoices);
        $latest = $invoices->first();

        return new SubscriptionBillingReminderNotification(
            title: $content['title'],
            message: $content['message'],
            type: 'unpaid_invoice',
            invoiceUuid: $latest?->uuid,
            paymentMethod: $latest?->meta['payment_method'] ?? null,
        );
    }

    protected function subscriptionExpiringNotification(
        School $school,
        Subscription $subscription,
        int $daysRemaining,
    ): SubscriptionBillingReminderNotification {
        $content = $this->messageTemplates->billingExpiring($school, $subscription, $daysRemaining);

        return new SubscriptionBillingReminderNotification(
            title: $content['title'],
            message: $content['message'],
            type: 'subscription_expiring',
            daysRemaining: $daysRemaining,
        );
    }

    protected function notifyAdmins(Collection $admins, SubscriptionBillingReminderNotification $notification): int
    {
        foreach ($admins as $admin) {
            $admin->notify($notification);
        }

        return $admins->count();
    }

    protected function shouldSendAutomatic(int $schoolId, string $slot, string $type): bool
    {
        $key = "billing_reminder:auto:{$schoolId}:{$slot}:{$type}:".now()->toDateString();

        return Cache::add($key, true, now()->endOfDay());
    }

    public function currentSlot(): string
    {
        $hour = (int) now()->format('G');

        if ($hour < 12) {
            return 'morning';
        }

        if ($hour < 17) {
            return 'afternoon';
        }

        return 'evening';
    }
}
