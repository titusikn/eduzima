<?php

namespace App\Livewire\Admin;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Section;
use App\Models\Timetable;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\TimetableSchedulingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Timetable Builder')]
class TimetableBuilder extends Component
{
    #[Url]
    public string $tab = 'builder';

    public ?int $section_id = null;

    public ?int $term_id = null;

    public ?int $session_id = null;

    public ?string $drag_uuid = null;

    // Classroom form
    public bool $showClassroomForm = false;

    public string $room_name = '';

    public string $room_code = '';

    public string $room_capacity = '';

    public string $room_building = '';

    // Settings
    public int $periods_per_day = 6;

    public string $day_start_time = '08:00';

    public int $period_minutes = 45;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('academic.manage'), 403);
        $school = app(SchoolSettingsService::class)->currentSchool();
        if ($school) {
            $s = app(TimetableSchedulingService::class)->settingsForSchool($school->id);
            $this->periods_per_day = $s->periods_per_day;
            $this->day_start_time = $s->day_start_time?->format('H:i') ?? '08:00';
            $this->period_minutes = $s->period_minutes;
        }
    }

    public function updatedSectionId(): void
    {
        $this->drag_uuid = null;
    }

    public function generateSmart(TimetableSchedulingService $scheduler, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && $this->section_id, 404);

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->findOrFail($this->section_id);

        try {
            $result = $scheduler->generateSmart($school, $section, $this->term_id, $this->session_id);
            $msg = "Generated {$result['created']->count()} lessons.";
            if ($result['unplaced'] > 0) {
                $msg .= " {$result['unplaced']} could not be placed (add slots or classrooms).";
            }
            $this->dispatch('toast', type: 'success', message: $msg);
        } catch (\Throwable $e) {
            $this->addError('generate', $e->getMessage());
        }
    }

    public function clearTimetable(AcademicService $academic, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && $this->section_id, 404);

        $section = Section::withoutGlobalScopes()->where('school_id', $school->id)->findOrFail($this->section_id);
        $academic->clearTimetable($section, $this->term_id);
        $this->dispatch('toast', type: 'success', message: 'Timetable cleared.');
    }

    public function startDrag(string $uuid): void
    {
        $this->drag_uuid = $uuid;
    }

    public function dropOnCell(string $day, int $period, TimetableSchedulingService $scheduler, SchoolSettingsService $settings): void
    {
        if (! $this->drag_uuid) {
            return;
        }

        $school = $settings->currentSchool();
        $entry = Timetable::withoutGlobalScopes()
            ->where('school_id', $school?->id)
            ->where('uuid', $this->drag_uuid)
            ->first();

        if (! $entry) {
            $this->drag_uuid = null;

            return;
        }

        $result = $scheduler->moveEntry($entry, $day, $period, $this->term_id);

        if (! $result['ok']) {
            $this->dispatch('toast', type: 'error', message: $result['message'] ?? 'Cannot move: clash detected.');

            return;
        }

        $this->drag_uuid = null;
        $this->dispatch('toast', type: 'success', message: 'Lesson moved.');
    }

    public function toggleAvailability(int $teacherId, string $day, int $period, TimetableSchedulingService $scheduler): void
    {
        $teacher = \App\Models\Teacher::withoutGlobalScopes()->findOrFail($teacherId);
        $existing = \App\Models\TeacherAvailability::where('teacher_id', $teacherId)
            ->where('day_of_week', $day)
            ->where('period', $period)
            ->first();

        $next = ! ($existing?->is_available ?? true);
        $scheduler->setTeacherAvailability($teacher, $day, $period, $next);
    }

    public function saveClassroom(TimetableSchedulingService $scheduler, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate(['room_name' => 'required|string|max:120']);
        $scheduler->saveClassroom($school, [
            'name' => $this->room_name,
            'code' => $this->room_code,
            'capacity' => $this->room_capacity ?: null,
            'building' => $this->room_building,
        ]);

        $this->reset(['showClassroomForm', 'room_name', 'room_code', 'room_capacity', 'room_building']);
        $this->dispatch('toast', type: 'success', message: 'Classroom added.');
    }

    public function saveSettings(TimetableSchedulingService $scheduler, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $scheduler->saveSettings($school, [
            'periods_per_day' => $this->periods_per_day,
            'day_start_time' => $this->day_start_time,
            'period_minutes' => $this->period_minutes,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Timetable settings saved.');
    }

    public function render(
        TimetableSchedulingService $scheduler,
        AcademicService $academic,
        SchoolSettingsService $settings,
    ): mixed {
        $school = $settings->currentSchool();
        $ttSettings = $school ? $scheduler->settingsForSchool($school->id) : null;

        $entries = collect();
        $grid = ['days' => [], 'periods' => [], 'grid' => []];

        if ($school && $this->section_id) {
            $entries = $academic->getTimetableForSection($this->section_id, $this->term_id);
            $grid = $scheduler->buildGrid($entries, $ttSettings);
        }

        $availability = $school && $this->tab === 'availability'
            ? $scheduler->availabilityMatrix($school->id, $ttSettings)
            : null;

        return view('livewire.admin.timetable-builder', [
            'school' => $school,
            'sections' => $school ? Section::withoutGlobalScopes()->where('school_id', $school->id)->with('schoolClass')->orderBy('name')->get() : collect(),
            'terms' => $school ? AcademicTerm::withoutGlobalScopes()->where('school_id', $school->id)->orderByDesc('start_date')->get() : collect(),
            'sessions' => $school ? AcademicSession::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'entries' => $entries,
            'grid' => $grid,
            'classrooms' => $school ? Classroom::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'availability' => $availability,
            'ttSettings' => $ttSettings,
        ]);
    }
}
