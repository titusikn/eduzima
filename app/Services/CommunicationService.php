<?php

namespace App\Services;

use App\Enums\AnnouncementType;
use App\Enums\CommunicationAudience;
use App\Enums\CommunicationChannel;
use App\Enums\DeliveryStatus;
use App\Enums\RoleName;
use App\Enums\SmsProvider;
use App\Enums\StudentStatus;
use App\Mail\SchoolAnnouncementMailable;
use App\Models\CommunicationDelivery;
use App\Models\CommunicationSetting;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\SchoolAnnouncement;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SchoolAnnouncementNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommunicationService
{
    public function __construct(
        protected SmsGatewayService $sms,
        protected SchoolMailDispatchService $mailDispatch,
        protected CommunicationQuotaService $quota,
    ) {}

    public function settingsForSchool(int $schoolId): CommunicationSetting
    {
        return CommunicationSetting::firstOrCreate(
            ['school_id' => $schoolId],
            [
                'default_sms_provider' => SmsProvider::Log,
                'sms_enabled' => false,
                'email_enabled' => true,
                'whatsapp_enabled' => false,
                'whatsapp_provider' => 'log',
                'sender_name' => null,
            ],
        );
    }

    public function saveSettings(School $school, array $data): CommunicationSetting
    {
        $setting = $this->settingsForSchool($school->id);
        $setting->update([
            'default_sms_provider' => $data['default_sms_provider'] ?? SmsProvider::Log,
            'sms_enabled' => $data['sms_enabled'] ?? false,
            'email_enabled' => $data['email_enabled'] ?? true,
            'whatsapp_enabled' => $data['whatsapp_enabled'] ?? false,
            'whatsapp_provider' => $data['whatsapp_provider'] ?? 'log',
            'sender_name' => $data['sender_name'] ?? null,
        ]);

        return $setting->fresh();
    }

    public function overview(int $schoolId): array
    {
        $announcements = SchoolAnnouncement::withoutGlobalScopes()->where('school_id', $schoolId);

        return [
            'total_sent' => (clone $announcements)->whereNotNull('sent_at')->count(),
            'pta' => (clone $announcements)->where('type', AnnouncementType::Pta)->count(),
            'events' => (clone $announcements)->where('type', AnnouncementType::Event)->count(),
            'broadcasts' => (clone $announcements)->where('type', AnnouncementType::Broadcast)->count(),
            'deliveries_sent' => CommunicationDelivery::whereHas('announcement', fn ($q) => $q->where('school_id', $schoolId))
                ->where('status', DeliveryStatus::Sent)->count(),
            'deliveries_failed' => CommunicationDelivery::whereHas('announcement', fn ($q) => $q->where('school_id', $schoolId))
                ->where('status', DeliveryStatus::Failed)->count(),
        ];
    }

    public function paginateAnnouncements(int $schoolId, ?string $type = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = SchoolAnnouncement::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['creator', 'section.schoolClass'])
            ->latest();

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate($perPage);
    }

    public function createAndSend(School $school, array $data, User $sender): SchoolAnnouncement
    {
        $settings = $this->settingsForSchool($school->id);
        $channels = $this->normalizeChannels($data['channels'] ?? [], $settings);

        $announcement = SchoolAnnouncement::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'type' => $data['type'] ?? AnnouncementType::Broadcast->value,
            'title' => $data['title'],
            'body' => $data['body'],
            'channels' => $channels,
            'audience' => $data['audience'] ?? CommunicationAudience::AllParents->value,
            'section_id' => $data['section_id'] ?? null,
            'event_starts_at' => $data['event_starts_at'] ?? null,
            'event_ends_at' => $data['event_ends_at'] ?? null,
            'event_location' => $data['event_location'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'created_by' => $sender->id,
        ]);

        return $this->dispatchAnnouncement($announcement, $settings);
    }

    public function dispatchAnnouncement(SchoolAnnouncement $announcement, ?CommunicationSetting $settings = null): SchoolAnnouncement
    {
        $settings ??= $this->settingsForSchool($announcement->school_id);
        $school = School::query()->findOrFail($announcement->school_id);
        $recipients = $this->resolveAudience($announcement);
        $smsProvider = $settings->default_sms_provider;
        $handleMailSeparately = $announcement->hasChannel('mail');

        if ($handleMailSeparately) {
            set_time_limit(0);

            if ($this->quota->usesPlatformMail($school)) {
                $this->quota->assertCanSend(
                    $school,
                    'emails_per_month',
                    $this->countEmailRecipients($announcement, $recipients),
                );
            }
        }

        if ($announcement->hasChannel('sms') && $this->quota->usesPlatformSms($school)) {
            $this->quota->assertCanSend(
                $school,
                'sms_per_month',
                $this->countSmsRecipients($recipients),
            );
        }

        DB::transaction(function () use ($announcement, $recipients, $smsProvider, $handleMailSeparately) {
            foreach ($recipients as $user) {
                try {
                    $user->notify(new SchoolAnnouncementNotification(
                        $announcement,
                        $smsProvider,
                        skipMail: $handleMailSeparately,
                    ));
                } catch (Throwable $e) {
                    Log::warning('School announcement notify failed', [
                        'announcement_id' => $announcement->id,
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);

                    continue;
                }

                if ($announcement->hasChannel('database')) {
                    CommunicationDelivery::updateOrCreate(
                        [
                            'school_announcement_id' => $announcement->id,
                            'user_id' => $user->id,
                            'channel' => 'database',
                        ],
                        [
                            'status' => DeliveryStatus::Sent,
                            'provider' => 'database',
                            'sent_at' => now(),
                        ],
                    );
                }
            }
        });

        if ($handleMailSeparately) {
            $this->deliverAnnouncementEmails($announcement, $recipients, $school);
        }

        $announcement->update([
            'sent_at' => now(),
            'recipients_count' => $this->countReach($announcement, $recipients),
        ]);

        return $announcement->fresh();
    }

    /**
     * @return Collection<int, User>
     */
    public function resolveAudience(SchoolAnnouncement $announcement): Collection
    {
        $schoolId = $announcement->school_id;

        return match ($announcement->audience) {
            CommunicationAudience::AllParents => $this->usersWithRole($schoolId, RoleName::Parent->value),
            CommunicationAudience::AllTeachers => $this->usersWithRole($schoolId, RoleName::Teacher->value),
            CommunicationAudience::AllStudents => $this->usersWithRole($schoolId, RoleName::Student->value),
            CommunicationAudience::Everyone => User::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', [
                    RoleName::Parent->value,
                    RoleName::Teacher->value,
                    RoleName::Student->value,
                    RoleName::SchoolAdmin->value,
                ]))
                ->get(),
            CommunicationAudience::SectionParents => $this->parentsInSection($schoolId, $announcement->section_id),
        };
    }

    protected function usersWithRole(int $schoolId, string $role): Collection
    {
        return User::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereHas('roles', fn ($q) => $q->where('name', $role))
            ->get();
    }

    protected function parentsInSection(int $schoolId, ?int $sectionId): Collection
    {
        if (! $sectionId) {
            return collect();
        }

        $parentIds = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('section_id', $sectionId)
            ->whereNotNull('parent_id')
            ->pluck('parent_id')
            ->unique();

        $userIds = ParentModel::withoutGlobalScopes()
            ->whereIn('id', $parentIds)
            ->whereNotNull('user_id')
            ->pluck('user_id');

        return User::withoutGlobalScopes()->whereIn('id', $userIds)->get();
    }

    public function paginateDeliveries(int $schoolId, int $perPage = 20): LengthAwarePaginator
    {
        return CommunicationDelivery::query()
            ->whereHas('announcement', fn ($q) => $q->where('school_id', $schoolId))
            ->with(['user', 'announcement'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * @param  list<string>  $requested
     * @return list<string>
     */
    protected function normalizeChannels(array $requested, CommunicationSetting $settings): array
    {
        $channels = array_values(array_unique($requested));

        if ($channels === []) {
            $channels = [CommunicationChannel::Database->value];
        }

        // In-app is always included — primary channel for school alerts.
        if (! in_array(CommunicationChannel::Database->value, $channels, true)) {
            array_unshift($channels, CommunicationChannel::Database->value);
        }

        if (! $settings->email_enabled) {
            $channels = array_values(array_diff($channels, [CommunicationChannel::Mail->value]));
        }

        if (! $settings->sms_enabled) {
            $channels = array_values(array_diff($channels, [CommunicationChannel::Sms->value]));
        }

        if (! $settings->whatsapp_enabled) {
            $channels = array_values(array_diff($channels, [CommunicationChannel::Whatsapp->value]));
        }

        return $channels;
    }

    /**
     * @param  Collection<int, User>  $userRecipients
     */
    protected function deliverAnnouncementEmails(
        SchoolAnnouncement $announcement,
        Collection $userRecipients,
        School $school,
    ): int {
        $contacts = $this->emailContactsForAnnouncement($announcement, $userRecipients);

        $sent = 0;
        $seen = [];
        $provider = $this->mailDispatch->providerLabel($school);

        foreach ($contacts as $contact) {
            $email = strtolower(trim((string) ($contact['email'] ?? '')));

            if ($email === '' || isset($seen[$email]) || ! $this->hasDeliverableEmail($email)) {
                continue;
            }

            $seen[$email] = true;

            if ($this->sendAnnouncementEmail($school, $announcement, $email, $contact['name'] ?? null)) {
                $sent++;

                if (! empty($contact['user_id'])) {
                    CommunicationDelivery::updateOrCreate(
                        [
                            'school_announcement_id' => $announcement->id,
                            'user_id' => $contact['user_id'],
                            'channel' => 'mail',
                        ],
                        [
                            'status' => DeliveryStatus::Sent,
                            'provider' => $provider,
                            'sent_at' => now(),
                            'error' => null,
                        ],
                    );
                }
            } elseif (! empty($contact['user_id'])) {
                CommunicationDelivery::updateOrCreate(
                    [
                        'school_announcement_id' => $announcement->id,
                        'user_id' => $contact['user_id'],
                        'channel' => 'mail',
                    ],
                    [
                        'status' => DeliveryStatus::Failed,
                        'provider' => $provider,
                        'error' => 'Email delivery failed',
                    ],
                );
            }
        }

        return $sent;
    }

    protected function sendAnnouncementEmail(
        School $school,
        SchoolAnnouncement $announcement,
        string $email,
        ?string $name,
    ): bool {
        try {
            return $this->mailDispatch->send(
                $school,
                $email,
                new SchoolAnnouncementMailable($announcement, $name, $school),
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('School announcement email failed', [
                'announcement_id' => $announcement->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param  Collection<int, User>  $userRecipients
     * @return list<array{email: string, name: string|null, user_id: int|null}>
     */
    protected function emailContactsForAnnouncement(
        SchoolAnnouncement $announcement,
        Collection $userRecipients,
    ): array {
        if ($announcement->audience === CommunicationAudience::AllStudents) {
            return $this->studentEmailContacts($announcement->school_id);
        }

        return $userRecipients
            ->filter(fn (User $user) => filled($user->email))
            ->map(fn (User $user) => [
                'email' => $user->email,
                'name' => $user->name,
                'user_id' => $user->id,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, User>  $userRecipients
     */
    protected function countEmailRecipients(
        SchoolAnnouncement $announcement,
        Collection $userRecipients,
    ): int {
        return count($this->emailContactsForAnnouncement($announcement, $userRecipients));
    }

    /**
     * @param  Collection<int, User>  $userRecipients
     */
    protected function countSmsRecipients(Collection $userRecipients): int
    {
        return $userRecipients
            ->filter(fn (User $user) => filled($user->routeNotificationForSms()))
            ->count();
    }

    /**
     * @return list<array{email: string, name: string, user_id: int|null}>
     */
    protected function studentEmailContacts(int $schoolId): array
    {
        return Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', StudentStatus::Active->value)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get(['email', 'first_name', 'last_name', 'other_name', 'user_id'])
            ->map(fn (Student $student) => [
                'email' => $student->email,
                'name' => $student->fullName(),
                'user_id' => $student->user_id,
            ])
            ->filter(fn (array $contact) => $this->hasDeliverableEmail($contact['email']))
            ->unique(fn (array $contact) => strtolower(trim($contact['email'])))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, User>  $userRecipients
     */
    protected function countReach(SchoolAnnouncement $announcement, Collection $userRecipients): int
    {
        if ($announcement->audience === CommunicationAudience::AllStudents) {
            if ($announcement->hasChannel('mail')) {
                return count($this->studentEmailContacts($announcement->school_id));
            }

            return $userRecipients->count();
        }

        return $userRecipients->count();
    }

    protected function hasDeliverableEmail(?string $email): bool
    {
        if (! filled($email)) {
            return false;
        }

        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }
}
