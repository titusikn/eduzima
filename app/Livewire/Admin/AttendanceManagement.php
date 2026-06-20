<?php

namespace App\Livewire\Admin;

use App\Enums\AttendanceStatus;
use App\Models\Section;
use App\Services\AttendanceService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
#[Title('Attendance Management')]
class AttendanceManagement extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'overview';

    public string $date = '';

    public ?int $section_id = null;

    /** @var array<int, string> */
    public array $studentRecords = [];

    /** @var array<int, string> */
    public array $teacherRecords = [];

    public string $report_from = '';

    public string $report_to = '';

    public ?int $report_section_id = null;

    public string $report_status = '';

    public string $analytics_from = '';

    public string $analytics_to = '';

    // QR
    public ?int $qr_section_id = null;

    public string $qr_date = '';

    public string $qr_label = '';

    public ?string $activeQrUuid = null;

    // Settings
    public bool $alert_on_absent = true;

    public bool $alert_on_late = true;

    public bool $alert_on_excused = false;

    public bool $biometric_enabled = false;

    public int $qr_session_hours = 8;

    // Biometric device form
    public bool $showDeviceForm = false;

    public string $device_name = '';

    public string $device_uid = '';

    public string $device_type = 'fingerprint';

    public string $device_location = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('attendance.view'), 403);
        $today = now()->toDateString();
        $this->date = $today;
        $this->qr_date = $today;
        $this->report_from = now()->startOfMonth()->toDateString();
        $this->report_to = $today;
        $this->analytics_from = now()->startOfMonth()->toDateString();
        $this->analytics_to = $today;

        if ($this->tab === 'settings') {
            $this->loadSettings();
        }
    }

    public function updatedTab(): void
    {
        if ($this->tab === 'settings') {
            $this->loadSettings();
        }
        if ($this->tab === 'teachers') {
            $this->loadTeacherGrid();
        }
    }

    public function loadSettings(): void
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return;
        }

        $s = app(AttendanceService::class)->settingsForSchool($school->id);
        $this->alert_on_absent = $s->alert_on_absent;
        $this->alert_on_late = $s->alert_on_late;
        $this->alert_on_excused = $s->alert_on_excused;
        $this->biometric_enabled = $s->biometric_enabled;
        $this->qr_session_hours = $s->qr_session_hours;
    }

    public function updatedSectionId(): void
    {
        $this->loadStudentGrid();
    }

    public function updatedDate(): void
    {
        $this->loadStudentGrid();
    }

    public function loadStudentGrid(): void
    {
        if (! $this->section_id) {
            $this->studentRecords = [];

            return;
        }

        $grid = app(AttendanceService::class)->studentGrid($this->section_id, $this->date);
        $this->studentRecords = $grid['records'];
    }

    public function loadTeacherGrid(): void
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return;
        }

        $grid = app(AttendanceService::class)->teacherGrid($school->id, $this->date);
        $this->teacherRecords = $grid['records'];
    }

    public function markAllPresent(): void
    {
        foreach (array_keys($this->studentRecords) as $id) {
            $this->studentRecords[$id] = AttendanceStatus::Present->value;
        }
    }

    public function saveStudents(AttendanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $this->validate([
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $service->saveStudentAttendance($this->section_id, $this->date, $this->studentRecords, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Student attendance saved. Parents notified where configured.');
    }

    public function saveTeachers(AttendanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate(['date' => 'required|date']);
        $service->saveTeacherAttendance($school->id, $this->date, $this->teacherRecords, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Teacher attendance saved.');
    }

    public function createQrSession(AttendanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate([
            'qr_section_id' => 'required|exists:sections,id',
            'qr_date' => 'required|date',
        ]);

        $session = $service->createQrSession($school, $this->qr_section_id, $this->qr_date, auth()->user(), $this->qr_label);
        $this->activeQrUuid = $session->uuid;
        $this->tab = 'qr';
        $this->dispatch('toast', type: 'success', message: 'QR session created.');
    }

    public function saveSettings(AttendanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $service->saveSettings($school, [
            'alert_on_absent' => $this->alert_on_absent,
            'alert_on_late' => $this->alert_on_late,
            'alert_on_excused' => $this->alert_on_excused,
            'biometric_enabled' => $this->biometric_enabled,
            'qr_session_hours' => $this->qr_session_hours,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Attendance settings saved.');
    }

    public function saveDevice(AttendanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate([
            'device_name' => 'required|string|max:120',
            'device_uid' => 'required|string|max:128',
        ]);

        $device = $service->saveBiometricDevice($school, [
            'name' => $this->device_name,
            'device_uid' => $this->device_uid,
            'device_type' => $this->device_type,
            'location' => $this->device_location,
        ]);

        $this->showDeviceForm = false;
        $this->device_name = '';
        $this->device_uid = '';
        $this->dispatch('toast', type: 'success', message: "Device registered. API secret: {$device->api_secret}");
    }

    public function exportReport(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('attendance.view'), 403);
        $school = app(SchoolSettingsService::class)->currentSchool();
        abort_unless($school, 404);

        $rows = app(AttendanceService::class)->studentReport($school->id, [
            'from' => $this->report_from,
            'to' => $this->report_to,
            'section_id' => $this->report_section_id,
            'status' => $this->report_status ?: null,
        ]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Student', 'Class', 'Status', 'Method']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->date->format('Y-m-d'),
                    $r->student?->fullName(),
                    $r->student?->section?->schoolClass?->name.' — '.$r->student?->section?->name,
                    $r->status->label(),
                    $r->method->label(),
                ]);
            }
            fclose($out);
        }, 'attendance-report-'.now()->format('Y-m-d').'.csv');
    }

    public function render(AttendanceService $service, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();
        $canManage = auth()->user()?->can('attendance.manage');

        if ($school && $this->tab === 'students' && $this->section_id && $this->studentRecords === []) {
            $this->loadStudentGrid();
        }

        if ($school && $this->tab === 'teachers' && $this->teacherRecords === []) {
            $this->loadTeacherGrid();
        }

        $activeQr = ($school && $this->activeQrUuid)
            ? \App\Models\AttendanceQrSession::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('uuid', $this->activeQrUuid)
                ->first()
            : null;

        $studentGrid = ($this->section_id && $school)
            ? $service->studentGrid($this->section_id, $this->date)
            : ['students' => collect(), 'records' => []];

        if ($this->studentRecords === [] && ! empty($studentGrid['records'])) {
            $this->studentRecords = $studentGrid['records'];
        }

        $teacherGrid = $school ? $service->teacherGrid($school->id, $this->date) : ['teachers' => collect(), 'records' => []];
        if ($this->teacherRecords === [] && ! empty($teacherGrid['records'])) {
            $this->teacherRecords = $teacherGrid['records'];
        }

        return view('livewire.admin.attendance-management', [
            'school' => $school,
            'overview' => $school ? $service->overview($school->id, $this->date) : [],
            'sections' => $school ? Section::withoutGlobalScopes()->where('school_id', $school->id)->with('schoolClass')->orderBy('name')->get() : collect(),
            'students' => $studentGrid['students'],
            'teachers' => $teacherGrid['teachers'],
            'qrSessions' => $school && $this->tab === 'qr' ? $service->paginateQrSessions($school->id) : null,
            'devices' => $school && $this->tab === 'biometric' ? $service->paginateBiometricDevices($school->id) : null,
            'reportRows' => $school && $this->tab === 'reports' ? $service->studentReport($school->id, [
                'from' => $this->report_from,
                'to' => $this->report_to,
                'section_id' => $this->report_section_id,
                'status' => $this->report_status ?: null,
            ]) : collect(),
            'sectionSummary' => $school && $this->tab === 'reports' ? $service->sectionSummary($school->id, $this->report_from, $this->report_to) : collect(),
            'analytics' => $school && $this->tab === 'analytics' ? $service->analytics($school->id, $this->analytics_from, $this->analytics_to) : null,
            'activeQr' => $activeQr,
            'statuses' => AttendanceStatus::cases(),
            'canManage' => $canManage,
            'biometricEndpoint' => url('/api/attendance/biometric/punch'),
        ]);
    }
}
