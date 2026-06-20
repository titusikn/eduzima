<?php

namespace App\Services;

use App\Enums\PlatformBroadcastAudience;
use App\Enums\PlatformStaffFilter;
use App\Enums\PlatformStudentFilter;
use App\Enums\RoleName;
use App\Enums\StudentStatus;
use App\Enums\UserStatus;
use App\Mail\PlatformBroadcastMailable;
use App\Models\PlatformBroadcast;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PlatformBroadcastService
{
    /**
     * @return Collection<int, array{email: string, name: ?string}>
     */
    public function resolveRecipients(
        PlatformBroadcastAudience $audience,
        ?PlatformStudentFilter $studentFilter = null,
        ?PlatformStaffFilter $staffFilter = null,
    ): Collection {
        $recipients = match ($audience) {
            PlatformBroadcastAudience::All => $this->allRecipients(),
            PlatformBroadcastAudience::Students => $this->studentRecipients($studentFilter ?? PlatformStudentFilter::All),
            PlatformBroadcastAudience::Teachers => $this->staffRecipients(RoleName::Teacher, $staffFilter ?? PlatformStaffFilter::All),
            PlatformBroadcastAudience::Accountants => $this->staffRecipients(RoleName::Accountant, $staffFilter ?? PlatformStaffFilter::All),
            PlatformBroadcastAudience::Admins => $this->staffRecipients(RoleName::SchoolAdmin, $staffFilter ?? PlatformStaffFilter::All),
        };

        return $this->uniqueByEmail($recipients);
    }

    public function recipientCount(
        PlatformBroadcastAudience $audience,
        ?PlatformStudentFilter $studentFilter = null,
        ?PlatformStaffFilter $staffFilter = null,
    ): int {
        return $this->resolveRecipients($audience, $studentFilter, $staffFilter)->count();
    }

    public function send(
        User $sender,
        string $subject,
        string $body,
        PlatformBroadcastAudience $audience,
        ?PlatformStudentFilter $studentFilter = null,
        ?PlatformStaffFilter $staffFilter = null,
    ): PlatformBroadcast {
        $recipients = $this->resolveRecipients($audience, $studentFilter, $staffFilter);

        $broadcast = PlatformBroadcast::query()->create([
            'sent_by' => $sender->id,
            'subject' => $subject,
            'body' => $body,
            'audience' => $audience,
            'student_filter' => $studentFilter,
            'staff_filter' => $staffFilter,
            'recipient_count' => $recipients->count(),
            'sent_count' => 0,
            'failed_count' => 0,
            'sent_at' => now(),
        ]);

        set_time_limit(max(120, (int) ini_get('max_execution_time')));

        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient['email'])->send(new PlatformBroadcastMailable(
                    $subject,
                    $body,
                    $recipient['name'] ?? null,
                ));
                $sent++;
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Platform broadcast email failed', [
                    'email' => $recipient['email'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $broadcast->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
        ]);

        return $broadcast->fresh(['sender']);
    }

    /** @return Collection<int, array{email: string, name: ?string}> */
    protected function allRecipients(): Collection
    {
        $users = User::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get(['id', 'name', 'email']);

        $fromUsers = $users->map(fn (User $user) => [
            'email' => strtolower(trim($user->email)),
            'name' => $user->name,
        ]);

        $fromStudents = $this->studentRecipients(PlatformStudentFilter::All);

        return $fromUsers->merge($fromStudents);
    }

    /** @return Collection<int, array{email: string, name: ?string}> */
    protected function studentRecipients(PlatformStudentFilter $filter): Collection
    {
        $query = Student::withoutGlobalScopes()
            ->with('user:id,name,email');

        $query = match ($filter) {
            PlatformStudentFilter::Graduated => $query->where('status', StudentStatus::Graduated),
            PlatformStudentFilter::InSchool => $query->whereNotIn('status', [
                StudentStatus::Graduated,
                StudentStatus::Transferred,
                StudentStatus::Archived,
            ]),
            PlatformStudentFilter::All => $query,
        };

        return $query->get()->map(function (Student $student) {
            $email = $student->user?->email ?: $student->email;
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return null;
            }

            return [
                'email' => strtolower(trim($email)),
                'name' => $student->fullName(),
            ];
        })->filter()->values();
    }

    /** @return Collection<int, array{email: string, name: ?string}> */
    protected function staffRecipients(RoleName $role, PlatformStaffFilter $filter): Collection
    {
        $query = User::role($role->value)
            ->whereNotNull('email')
            ->where('email', '!=', '');

        $query = match ($filter) {
            PlatformStaffFilter::Serving => $query->where('status', UserStatus::Active),
            PlatformStaffFilter::NotServing => $query->whereIn('status', [
                UserStatus::Inactive,
                UserStatus::Suspended,
            ]),
            PlatformStaffFilter::All => $query,
        };

        return $query->get(['name', 'email'])->map(fn (User $user) => [
            'email' => strtolower(trim($user->email)),
            'name' => $user->name,
        ]);
    }

    /** @param Collection<int, array{email: string, name: ?string}> $recipients */
    protected function uniqueByEmail(Collection $recipients): Collection
    {
        return $recipients
            ->filter(fn (array $row) => filled($row['email'] ?? null))
            ->unique('email')
            ->values();
    }

    public function paginateHistory(int $perPage = 10)
    {
        return PlatformBroadcast::query()
            ->with('sender')
            ->latest()
            ->paginate($perPage);
    }
}
