<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\School;
use App\Models\SchoolTimetableSetting;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TeacherAvailability;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TimetableSchedulingService
{
    public function settingsForSchool(int $schoolId): SchoolTimetableSetting
    {
        return SchoolTimetableSetting::firstOrCreate(
            ['school_id' => $schoolId],
            [
                'days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                'periods_per_day' => 6,
                'day_start_time' => '08:00',
                'period_minutes' => 45,
                'break_after_period' => 3,
                'break_minutes' => 15,
            ],
        );
    }

    public function saveSettings(School $school, array $data): SchoolTimetableSetting
    {
        $setting = $this->settingsForSchool($school->id);
        $setting->update([
            'days' => $data['days'] ?? $setting->days,
            'periods_per_day' => (int) ($data['periods_per_day'] ?? $setting->periods_per_day),
            'day_start_time' => $data['day_start_time'] ?? $setting->day_start_time,
            'period_minutes' => (int) ($data['period_minutes'] ?? $setting->period_minutes),
            'break_after_period' => $data['break_after_period'] ?? $setting->break_after_period,
            'break_minutes' => (int) ($data['break_minutes'] ?? $setting->break_minutes),
        ]);

        return $setting->fresh();
    }

    public function periodTimes(SchoolTimetableSetting $settings): array
    {
        $times = [];
        $start = Carbon::parse($settings->day_start_time);
        $periodMinutes = $settings->period_minutes;
        $breakMinutes = $settings->break_minutes;
        $breakAfter = $settings->break_after_period;

        for ($p = 1; $p <= $settings->periods_per_day; $p++) {
            $offset = 0;
            for ($i = 1; $i < $p; $i++) {
                $offset += $periodMinutes;
                if ($breakAfter && $i === $breakAfter) {
                    $offset += $breakMinutes;
                }
            }

            $periodStart = $start->copy()->addMinutes($offset);
            $periodEnd = $periodStart->copy()->addMinutes($periodMinutes);

            $times[$p] = [
                'start' => $periodStart->format('H:i'),
                'end' => $periodEnd->format('H:i'),
            ];
        }

        return $times;
    }

    /**
     * @return array{created: Collection, unplaced: int, clashes_prevented: int}
     */
    public function generateSmart(
        School $school,
        Section $section,
        ?int $academicTermId = null,
        ?int $academicSessionId = null,
        bool $clearExisting = true,
    ): array {
        return DB::transaction(function () use ($school, $section, $academicTermId, $academicSessionId, $clearExisting) {
            $settings = $this->settingsForSchool($school->id);
            $days = $settings->dayList();
            $periodsPerDay = $settings->periods_per_day;
            $periodTimes = $this->periodTimes($settings);

            if ($clearExisting) {
                Timetable::withoutGlobalScopes()
                    ->where('section_id', $section->id)
                    ->when($academicTermId, fn ($q) => $q->where('academic_term_id', $academicTermId))
                    ->delete();
            }

            $section->load(['subjects' => fn ($q) => $q->with('department')]);
            if ($section->subjects->isEmpty()) {
                throw new RuntimeException('Assign subjects to this class arm before generating a timetable.');
            }

            $classrooms = Classroom::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $teacherBusy = $this->teacherOccupancyMap($school->id, $academicTermId, $section->id);
            $roomBusy = $this->roomOccupancyMap($school->id, $academicTermId, $section->id);
            $sectionBusy = [];
            $unavailable = $this->teacherUnavailabilityMap($school->id);

            $lessons = $this->buildLessonQueue($section);
            $slots = $this->shuffledSlots($days, $periodsPerDay);

            $created = collect();
            $unplaced = 0;
            $clashesPrevented = 0;

            foreach ($lessons as $lesson) {
                $placed = false;

                foreach ($slots as [$day, $period]) {
                    if (isset($sectionBusy["{$day}-{$period}"])) {
                        continue;
                    }

                    $teacherId = $lesson['teacher_id'];
                    if ($teacherId) {
                        $tKey = "{$teacherId}-{$day}-{$period}";
                        if (isset($teacherBusy[$tKey]) || ($unavailable[$tKey] ?? false)) {
                            $clashesPrevented++;

                            continue;
                        }
                    }

                    $classroom = $this->pickClassroom($classrooms, $roomBusy, $day, $period, $section->room);
                    $roomKey = $classroom
                        ? "c{$classroom->id}-{$day}-{$period}"
                        : ($section->room ? "r{$section->room}-{$day}-{$period}" : null);

                    if ($roomKey && isset($roomBusy[$roomKey])) {
                        $clashesPrevented++;

                        continue;
                    }

                    $times = $periodTimes[$period] ?? ['start' => null, 'end' => null];

                    $entry = Timetable::withoutGlobalScopes()->create([
                        'school_id' => $school->id,
                        'section_id' => $section->id,
                        'subject_id' => $lesson['subject_id'],
                        'teacher_id' => $teacherId,
                        'academic_term_id' => $academicTermId,
                        'academic_session_id' => $academicSessionId,
                        'day_of_week' => $day,
                        'period' => $period,
                        'start_time' => $times['start'],
                        'end_time' => $times['end'],
                        'room' => $classroom?->name ?? $section->room,
                        'classroom_id' => $classroom?->id,
                    ]);

                    $sectionBusy["{$day}-{$period}"] = true;
                    if ($teacherId) {
                        $teacherBusy["{$teacherId}-{$day}-{$period}"] = true;
                    }
                    if ($roomKey) {
                        $roomBusy[$roomKey] = true;
                    }

                    $created->push($entry);
                    $placed = true;
                    break;
                }

                if (! $placed) {
                    $unplaced++;
                }
            }

            $created->each(fn (Timetable $t) => $t->load(['subject', 'teacher.user', 'classroom']));

            return [
                'created' => $created,
                'unplaced' => $unplaced,
                'clashes_prevented' => $clashesPrevented,
            ];
        });
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function moveEntry(
        Timetable $entry,
        string $day,
        int $period,
        ?int $academicTermId = null,
    ): array {
        $clash = $this->detectClash(
            $entry->school_id,
            $entry->section_id,
            $entry->teacher_id,
            $entry->classroom_id,
            $entry->room,
            $day,
            $period,
            $academicTermId ?? $entry->academic_term_id,
            $entry->id,
        );

        if ($clash) {
            return ['ok' => false, 'message' => $clash];
        }

        $settings = $this->settingsForSchool($entry->school_id);
        $times = $this->periodTimes($settings)[$period] ?? ['start' => null, 'end' => null];

        $entry->update([
            'day_of_week' => $day,
            'period' => $period,
            'start_time' => $times['start'],
            'end_time' => $times['end'],
        ]);

        return ['ok' => true];
    }

    public function detectClash(
        int $schoolId,
        int $sectionId,
        ?int $teacherId,
        ?int $classroomId,
        ?string $room,
        string $day,
        int $period,
        ?int $academicTermId,
        ?int $ignoreEntryId = null,
    ): ?string {
        $base = Timetable::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('day_of_week', $day)
            ->where('period', $period)
            ->when($academicTermId, fn ($q) => $q->where('academic_term_id', $academicTermId));

        if ($ignoreEntryId) {
            $base->where('id', '!=', $ignoreEntryId);
        }

        if ((clone $base)->where('section_id', $sectionId)->exists()) {
            return 'This class already has a lesson in that slot.';
        }

        if ($teacherId && (clone $base)->where('teacher_id', $teacherId)->exists()) {
            return 'Teacher is already scheduled in that period.';
        }

        if ($classroomId && (clone $base)->where('classroom_id', $classroomId)->exists()) {
            return 'Classroom is already in use in that period.';
        }

        if ($room && (clone $base)->where('room', $room)->whereNull('classroom_id')->exists()) {
            return 'Room is already in use in that period.';
        }

        if ($teacherId) {
            $unavailable = TeacherAvailability::where('teacher_id', $teacherId)
                ->where('day_of_week', $day)
                ->where('period', $period)
                ->where('is_available', false)
                ->exists();

            if ($unavailable) {
                return 'Teacher is marked unavailable for that period.';
            }
        }

        return null;
    }

    public function buildGrid(Collection $entries, ?SchoolTimetableSetting $settings = null): array
    {
        $days = $settings?->dayList() ?? ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        $maxPeriod = max($settings?->periods_per_day ?? 6, (int) $entries->max('period') ?: 6);
        $grid = [];

        foreach ($days as $day) {
            for ($p = 1; $p <= $maxPeriod; $p++) {
                $grid[$day][$p] = $entries->first(fn ($s) => $s->day_of_week === $day && (int) $s->period === $p);
            }
        }

        return ['days' => $days, 'periods' => range(1, $maxPeriod), 'grid' => $grid];
    }

    public function saveClassroom(School $school, array $data, ?Classroom $classroom = null): Classroom
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'building' => $data['building'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($classroom) {
            $classroom->update($payload);

            return $classroom->fresh();
        }

        return Classroom::withoutGlobalScopes()->create($payload);
    }

    public function setTeacherAvailability(Teacher $teacher, string $day, int $period, bool $available): void
    {
        TeacherAvailability::updateOrCreate(
            [
                'teacher_id' => $teacher->id,
                'day_of_week' => $day,
                'period' => $period,
            ],
            ['is_available' => $available],
        );
    }

    public function availabilityMatrix(int $schoolId, ?SchoolTimetableSetting $settings = null): array
    {
        $settings ??= $this->settingsForSchool($schoolId);
        $teachers = Teacher::withoutGlobalScopes()->where('school_id', $schoolId)->with('user')->get();
        $records = TeacherAvailability::whereIn('teacher_id', $teachers->pluck('id'))->get();

        $matrix = [];
        foreach ($teachers as $teacher) {
            foreach ($settings->dayList() as $day) {
                for ($p = 1; $p <= $settings->periods_per_day; $p++) {
                    $row = $records->first(fn ($r) => $r->teacher_id === $teacher->id
                        && $r->day_of_week === $day
                        && (int) $r->period === $p);
                    $matrix[$teacher->id][$day][$p] = $row ? $row->is_available : true;
                }
            }
        }

        return ['teachers' => $teachers, 'matrix' => $matrix, 'settings' => $settings];
    }

    /**
     * @return list<array{subject_id: int, teacher_id: ?int, weekly_periods: int}>
     */
    protected function buildLessonQueue(Section $section): array
    {
        $lessons = [];

        foreach ($section->subjects as $subject) {
            $weekly = (int) ($subject->pivot->weekly_periods ?? 3);
            $weekly = max(1, min(10, $weekly));

            for ($i = 0; $i < $weekly; $i++) {
                $lessons[] = [
                    'subject_id' => $subject->id,
                    'teacher_id' => $subject->pivot->teacher_id,
                ];
            }
        }

        shuffle($lessons);

        return $lessons;
    }

    /**
     * @return list<array{0: string, 1: int}>
     */
    protected function shuffledSlots(array $days, int $periodsPerDay): array
    {
        $slots = [];
        foreach ($days as $day) {
            for ($p = 1; $p <= $periodsPerDay; $p++) {
                $slots[] = [$day, $p];
            }
        }
        shuffle($slots);

        return $slots;
    }

    protected function teacherOccupancyMap(int $schoolId, ?int $termId, ?int $excludeSectionId = null): array
    {
        $map = [];
        $query = Timetable::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereNotNull('teacher_id')
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId));

        if ($excludeSectionId) {
            $query->where('section_id', '!=', $excludeSectionId);
        }

        foreach ($query->get(['teacher_id', 'day_of_week', 'period']) as $row) {
            $map["{$row->teacher_id}-{$row->day_of_week}-{$row->period}"] = true;
        }

        return $map;
    }

    protected function roomOccupancyMap(int $schoolId, ?int $termId, ?int $excludeSectionId = null): array
    {
        $map = [];
        $query = Timetable::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId));

        if ($excludeSectionId) {
            $query->where('section_id', '!=', $excludeSectionId);
        }

        foreach ($query->get(['classroom_id', 'room', 'day_of_week', 'period']) as $row) {
            if ($row->classroom_id) {
                $map["c{$row->classroom_id}-{$row->day_of_week}-{$row->period}"] = true;
            } elseif ($row->room) {
                $map["r{$row->room}-{$row->day_of_week}-{$row->period}"] = true;
            }
        }

        return $map;
    }

    protected function teacherUnavailabilityMap(int $schoolId): array
    {
        $map = [];
        $teacherIds = Teacher::withoutGlobalScopes()->where('school_id', $schoolId)->pluck('id');

        foreach (TeacherAvailability::whereIn('teacher_id', $teacherIds)->where('is_available', false)->get() as $row) {
            $map["{$row->teacher_id}-{$row->day_of_week}-{$row->period}"] = true;
        }

        return $map;
    }

    protected function pickClassroom(
        Collection $classrooms,
        array $roomBusy,
        string $day,
        int $period,
        ?string $fallbackRoom,
    ): ?Classroom {
        foreach ($classrooms as $classroom) {
            $key = "c{$classroom->id}-{$day}-{$period}";
            if (! isset($roomBusy[$key])) {
                return $classroom;
            }
        }

        return null;
    }
}
