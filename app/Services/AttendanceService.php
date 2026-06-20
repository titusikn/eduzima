<?php

namespace App\Services;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\AttendanceQrSession;
use App\Models\AttendanceSetting;
use App\Models\BiometricDevice;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAttendanceLog;
use App\Models\User;
use App\Notifications\AttendanceAlertNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AttendanceService
{
    public function settingsForSchool(int $schoolId): AttendanceSetting
    {
        return AttendanceSetting::firstOrCreate(
            ['school_id' => $schoolId],
            config('attendance.defaults'),
        );
    }

    public function saveSettings(School $school, array $data): AttendanceSetting
    {
        $setting = $this->settingsForSchool($school->id);
        $setting->update([
            'alert_on_absent' => $data['alert_on_absent'] ?? true,
            'alert_on_late' => $data['alert_on_late'] ?? true,
            'alert_on_excused' => $data['alert_on_excused'] ?? false,
            'biometric_enabled' => $data['biometric_enabled'] ?? false,
            'qr_session_hours' => (int) ($data['qr_session_hours'] ?? 8),
        ]);

        return $setting->fresh();
    }

    public function overview(int $schoolId, ?string $date = null): array
    {
        $date = $date ?? now()->toDateString();
        $studentQuery = Attendance::withoutGlobalScopes()->where('school_id', $schoolId)->where('date', $date);
        $teacherQuery = TeacherAttendanceLog::withoutGlobalScopes()->where('school_id', $schoolId)->where('date', $date);

        $totalStudents = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', StudentStatus::Active)
            ->count();

        $marked = (clone $studentQuery)->count();

        return [
            'date' => $date,
            'students_marked' => $marked,
            'students_total' => $totalStudents,
            'present' => (clone $studentQuery)->where('status', AttendanceStatus::Present)->count(),
            'absent' => (clone $studentQuery)->where('status', AttendanceStatus::Absent)->count(),
            'late' => (clone $studentQuery)->where('status', AttendanceStatus::Late)->count(),
            'teachers_marked' => $teacherQuery->count(),
            'qr_sessions_active' => AttendanceQrSession::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->where('expires_at', '>', now())
                ->count(),
            'biometric_devices' => BiometricDevice::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->count(),
        ];
    }

    /**
     * @return array{students: Collection, records: array<int, string>}
     */
    public function studentGrid(int $sectionId, string $date): array
    {
        $students = Student::withoutGlobalScopes()
            ->where('section_id', $sectionId)
            ->where('status', StudentStatus::Active)
            ->orderBy('first_name')
            ->get();

        $existing = Attendance::withoutGlobalScopes()
            ->where('section_id', $sectionId)
            ->where('date', $date)
            ->get()
            ->keyBy('student_id');

        $records = [];
        foreach ($students as $student) {
            $records[$student->id] = $existing->get($student->id)?->status->value ?? AttendanceStatus::Present->value;
        }

        return ['students' => $students, 'records' => $records];
    }

    /**
     * @param  array<int, string>  $records
     */
    public function saveStudentAttendance(
        int $sectionId,
        string $date,
        array $records,
        User $user,
        AttendanceMethod $method = AttendanceMethod::Manual,
        ?int $qrSessionId = null,
    ): void {
        $section = Section::withoutGlobalScopes()->findOrFail($sectionId);
        $settings = $this->settingsForSchool($section->school_id);

        DB::transaction(function () use ($section, $sectionId, $date, $records, $user, $method, $qrSessionId, $settings) {
            $toAlert = [];

            foreach ($records as $studentId => $statusValue) {
                $status = AttendanceStatus::from($statusValue);
                $previous = Attendance::withoutGlobalScopes()
                    ->where('student_id', (int) $studentId)
                    ->where('date', $date)
                    ->first();

                $record = Attendance::withoutGlobalScopes()->updateOrCreate(
                    [
                        'student_id' => (int) $studentId,
                        'date' => $date,
                    ],
                    [
                        'school_id' => $section->school_id,
                        'section_id' => $sectionId,
                        'status' => $status,
                        'method' => $method,
                        'check_in_at' => now(),
                        'marked_by' => $user->id,
                        'qr_session_id' => $qrSessionId,
                    ],
                );

                if ($this->shouldAlertParent($status, $settings) && ! $record->parent_alert_sent_at) {
                    if (! $previous || $previous->status !== $status) {
                        $toAlert[] = $record;
                    }
                }
            }

            foreach ($toAlert as $record) {
                $this->sendParentAlert($record);
            }
        });
    }

    public function markStudentViaQr(AttendanceQrSession $session, string $admissionNumber): Attendance
    {
        abort_unless($session->isValid(), 422, 'QR session expired or inactive.');

        $student = Student::withoutGlobalScopes()
            ->where('school_id', $session->school_id)
            ->where('section_id', $session->section_id)
            ->where('admission_number', trim($admissionNumber))
            ->where('status', StudentStatus::Active)
            ->firstOrFail();

        $marker = $session->creator ?? User::withoutGlobalScopes()
            ->where('school_id', $session->school_id)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['school-admin', 'teacher']))
            ->first();

        abort_unless($marker, 422, 'Cannot record attendance for this session.');

        $this->saveStudentAttendance(
            $session->section_id,
            $session->date->toDateString(),
            [$student->id => AttendanceStatus::Present->value],
            $marker,
            AttendanceMethod::Qr,
            $session->id,
        );

        $session->increment('scan_count');

        return Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('date', $session->date)
            ->firstOrFail();
    }

    public function createQrSession(School $school, int $sectionId, string $date, User $user, ?string $label = null): AttendanceQrSession
    {
        $settings = $this->settingsForSchool($school->id);
        $hours = max(1, (int) $settings->qr_session_hours);

        return AttendanceQrSession::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'section_id' => $sectionId,
            'token' => Str::random(48),
            'label' => $label ?: 'Class attendance',
            'date' => $date,
            'expires_at' => now()->addHours($hours),
            'is_active' => true,
            'created_by' => $user->id,
        ]);
    }

    public function qrSessionByToken(string $token): ?AttendanceQrSession
    {
        return AttendanceQrSession::withoutGlobalScopes()
            ->where('token', $token)
            ->with(['section.schoolClass', 'school'])
            ->first();
    }

    /**
     * @return array{teachers: Collection, records: array<int, string>}
     */
    public function teacherGrid(int $schoolId, string $date): array
    {
        $teachers = Teacher::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('user')
            ->orderBy('id')
            ->get();

        $existing = TeacherAttendanceLog::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('date', $date)
            ->get()
            ->keyBy('teacher_id');

        $records = [];
        foreach ($teachers as $teacher) {
            $records[$teacher->id] = $existing->get($teacher->id)?->status->value ?? AttendanceStatus::Present->value;
        }

        return ['teachers' => $teachers, 'records' => $records];
    }

    /**
     * @param  array<int, string>  $records
     */
    public function saveTeacherAttendance(int $schoolId, string $date, array $records, User $user): void
    {
        DB::transaction(function () use ($schoolId, $date, $records, $user) {
            foreach ($records as $teacherId => $statusValue) {
                TeacherAttendanceLog::withoutGlobalScopes()->updateOrCreate(
                    [
                        'teacher_id' => (int) $teacherId,
                        'date' => $date,
                    ],
                    [
                        'school_id' => $schoolId,
                        'status' => AttendanceStatus::from($statusValue),
                        'method' => AttendanceMethod::Manual,
                        'check_in_at' => now(),
                        'marked_by' => $user->id,
                    ],
                );
            }
        });
    }

    public function recordBiometricPunch(array $payload): array
    {
        $device = BiometricDevice::withoutGlobalScopes()
            ->where('device_uid', $payload['device_uid'] ?? '')
            ->where('is_active', true)
            ->firstOrFail();

        $secret = request()->header(config('attendance.biometric.api_header'));
        if ($device->api_secret && $secret !== $device->api_secret) {
            throw new RuntimeException('Invalid device credentials.');
        }

        $settings = $this->settingsForSchool($device->school_id);
        abort_unless($settings->biometric_enabled, 403, 'Biometric attendance is disabled for this school.');

        $date = isset($payload['punched_at'])
            ? Carbon::parse($payload['punched_at'])->toDateString()
            : now()->toDateString();

        $externalId = (string) ($payload['external_id'] ?? Str::uuid()->toString());
        $status = AttendanceStatus::from($payload['status'] ?? AttendanceStatus::Present->value);

        $device->update(['last_sync_at' => now()]);

        if (($payload['person_type'] ?? 'student') === 'teacher') {
            $teacher = Teacher::withoutGlobalScopes()
                ->where('school_id', $device->school_id)
                ->where('employee_id', $payload['identifier'] ?? '')
                ->firstOrFail();

            $log = TeacherAttendanceLog::withoutGlobalScopes()->updateOrCreate(
                ['teacher_id' => $teacher->id, 'date' => $date],
                [
                    'school_id' => $device->school_id,
                    'status' => $status,
                    'method' => AttendanceMethod::Biometric,
                    'check_in_at' => now(),
                    'biometric_device_id' => $device->id,
                    'biometric_external_id' => $externalId,
                ],
            );

            return ['type' => 'teacher', 'id' => $log->uuid, 'status' => $log->status->value];
        }

        $identifier = $payload['identifier'] ?? '';
        $student = Student::withoutGlobalScopes()
            ->where('school_id', $device->school_id)
            ->where(function ($q) use ($identifier) {
                $q->where('admission_number', $identifier)
                    ->orWhere('roll_number', $identifier);
            })
            ->firstOrFail();

        $record = Attendance::withoutGlobalScopes()->updateOrCreate(
            ['student_id' => $student->id, 'date' => $date],
            [
                'school_id' => $device->school_id,
                'section_id' => $student->section_id,
                'status' => $status,
                'method' => AttendanceMethod::Biometric,
                'check_in_at' => now(),
                'biometric_device_id' => $device->id,
                'biometric_external_id' => $externalId,
            ],
        );

        $settings = $this->settingsForSchool($device->school_id);
        if ($this->shouldAlertParent($status, $settings) && ! $record->parent_alert_sent_at) {
            $this->sendParentAlert($record);
        }

        return ['type' => 'student', 'id' => $record->uuid, 'status' => $record->status->value];
    }

    public function saveBiometricDevice(School $school, array $data, ?BiometricDevice $device = null): BiometricDevice
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'device_uid' => $data['device_uid'],
            'device_type' => $data['device_type'] ?? 'fingerprint',
            'location' => $data['location'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'config' => $data['config'] ?? null,
        ];

        if (! empty($data['api_secret'])) {
            $payload['api_secret'] = $data['api_secret'];
        } elseif (! $device) {
            $payload['api_secret'] = Str::random(32);
        }

        if ($device) {
            $device->update($payload);

            return $device->fresh();
        }

        return BiometricDevice::withoutGlobalScopes()->create($payload);
    }

    public function paginateQrSessions(int $schoolId, int $perPage = 10): LengthAwarePaginator
    {
        return AttendanceQrSession::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'creator'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateBiometricDevices(int $schoolId, int $perPage = 10): LengthAwarePaginator
    {
        return BiometricDevice::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function studentReport(int $schoolId, array $filters): Collection
    {
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();

        $query = Attendance::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereBetween('date', [$from, $to])
            ->with(['student.section.schoolClass']);

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('date')->limit(500)->get();
    }

    public function sectionSummary(int $schoolId, string $from, string $to): Collection
    {
        $sections = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('schoolClass')
            ->get();

        return $sections->map(function (Section $section) use ($from, $to, $schoolId) {
            $records = Attendance::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('section_id', $section->id)
                ->whereBetween('date', [$from, $to])
                ->get();

            $total = $records->count();
            $present = $records->filter(fn ($r) => in_array($r->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();

            return [
                'section' => $section,
                'total' => $total,
                'present' => $present,
                'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                'late' => $records->where('status', AttendanceStatus::Late)->count(),
                'rate' => $total > 0 ? round(($present / $total) * 100, 1) : null,
            ];
        })->sortByDesc('rate')->values();
    }

    public function analytics(int $schoolId, string $from, string $to): array
    {
        $records = Attendance::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereBetween('date', [$from, $to])
            ->get();

        $byMethod = $records->groupBy(fn ($r) => $r->method->value)->map->count();
        $byStatus = $records->groupBy(fn ($r) => $r->status->value)->map->count();

        $daily = $records->groupBy(fn ($r) => $r->date->format('Y-m-d'))
            ->map(function (Collection $day) {
                $total = $day->count();
                $present = $day->filter(fn ($r) => in_array($r->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();

                return [
                    'total' => $total,
                    'rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                ];
            })
            ->sortKeys();

        $total = $records->count();
        $present = $records->filter(fn ($r) => in_array($r->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();

        return [
            'total_records' => $total,
            'overall_rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            'by_status' => $byStatus,
            'by_method' => $byMethod,
            'daily_trend' => $daily,
            'chronic_absent' => $this->chronicAbsentees($schoolId, $from, $to),
        ];
    }

    public function chronicAbsentees(int $schoolId, string $from, string $to, int $minAbsentDays = 3): Collection
    {
        return Attendance::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereBetween('date', [$from, $to])
            ->where('status', AttendanceStatus::Absent)
            ->select('student_id', DB::raw('COUNT(*) as absent_days'))
            ->groupBy('student_id')
            ->havingRaw('COUNT(*) >= ?', [$minAbsentDays])
            ->with('student')
            ->get();
    }

    protected function shouldAlertParent(AttendanceStatus $status, AttendanceSetting $settings): bool
    {
        return match ($status) {
            AttendanceStatus::Absent => $settings->alert_on_absent,
            AttendanceStatus::Late => $settings->alert_on_late,
            AttendanceStatus::Excused => $settings->alert_on_excused,
            default => false,
        };
    }

    protected function sendParentAlert(Attendance $record): void
    {
        $student = $record->student()->with('parent.user')->first();
        if (! $student?->parent?->user) {
            return;
        }

        $title = match ($record->status) {
            AttendanceStatus::Absent => 'Absence alert',
            AttendanceStatus::Late => 'Late arrival',
            AttendanceStatus::Excused => 'Excused absence',
            default => 'Attendance update',
        };

        $message = sprintf(
            '%s was marked %s on %s.',
            $student->fullName(),
            $record->status->label(),
            $record->date->format('M j, Y'),
        );

        $student->parent->user->notify(new AttendanceAlertNotification(
            $title,
            $message,
            $student->id,
            $record->date->toDateString(),
        ));

        $record->update(['parent_alert_sent_at' => now()]);
    }
}
