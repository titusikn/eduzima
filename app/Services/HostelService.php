<?php

namespace App\Services;

use App\Enums\HostelAllocationStatus;
use App\Enums\HostelBedStatus;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\HostelRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class HostelService
{
    public function overview(int $schoolId): array
    {
        $hostels = Hostel::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->count();
        $rooms = HostelRoom::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->count();
        $beds = HostelBed::withoutGlobalScopes()->where('school_id', $schoolId)->count();
        $available = HostelBed::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', HostelBedStatus::Available->value)
            ->count();
        $occupied = HostelBed::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', HostelBedStatus::Occupied->value)
            ->count();
        $allocatedStudents = HostelAllocation::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', HostelAllocationStatus::Active->value)
            ->count();

        return [
            'hostels' => $hostels,
            'rooms' => $rooms,
            'beds' => $beds,
            'available_beds' => $available,
            'occupied_beds' => $occupied,
            'allocated_students' => $allocatedStudents,
        ];
    }

    public function paginateHostels(int $schoolId, int $perPage = 10): LengthAwarePaginator
    {
        return Hostel::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->withCount(['rooms'])
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function saveHostel(School $school, array $data, ?Hostel $hostel = null): Hostel
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'gender' => $data['gender'] ?? 'mixed',
            'address' => $data['address'] ?? null,
            'description' => $data['description'] ?? null,
            'warden_name' => $data['warden_name'] ?? null,
            'warden_phone' => $data['warden_phone'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($hostel) {
            $hostel->update($payload);

            return $hostel->fresh();
        }

        return Hostel::withoutGlobalScopes()->create($payload);
    }

    public function deleteHostel(Hostel $hostel): void
    {
        if (HostelAllocation::withoutGlobalScopes()
            ->where('school_id', $hostel->school_id)
            ->where('status', HostelAllocationStatus::Active->value)
            ->whereHas('bed.room', fn ($q) => $q->where('hostel_id', $hostel->id))
            ->exists()) {
            throw ValidationException::withMessages([
                'hostel' => ['Cannot delete a hostel with active student allocations. Vacate students first.'],
            ]);
        }

        $hostel->delete();
    }

    public function paginateRooms(int $schoolId, ?int $hostelId = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = HostelRoom::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['hostel'])
            ->withCount('beds');

        if ($hostelId) {
            $query->where('hostel_id', $hostelId);
        }

        return $query->orderBy('room_number')->paginate($perPage);
    }

    public function saveRoom(School $school, Hostel $hostel, array $data, ?HostelRoom $room = null): HostelRoom
    {
        $capacity = max(1, (int) ($data['capacity'] ?? 1));

        $payload = [
            'school_id' => $school->id,
            'hostel_id' => $hostel->id,
            'room_number' => $data['room_number'],
            'floor' => $data['floor'] ?? null,
            'room_type' => $data['room_type'] ?? 'dormitory',
            'capacity' => $capacity,
            'notes' => $data['notes'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        return DB::transaction(function () use ($payload, $room, $school, $capacity) {
            if ($room) {
                $room->update($payload);
                $room = $room->fresh();
            } else {
                $room = HostelRoom::withoutGlobalScopes()->create($payload);
            }

            $this->syncBedsForRoom($room, $capacity, $school->id);

            return $room->load('beds');
        });
    }

    public function syncBedsForRoom(HostelRoom $room, int $capacity, int $schoolId): void
    {
        $existing = HostelBed::query()
            ->where('hostel_room_id', $room->id)
            ->orderBy('label')
            ->get();

        $needed = $capacity - $existing->count();

        if ($needed > 0) {
            $start = $existing->count() + 1;
            for ($i = $start; $i <= $capacity; $i++) {
                HostelBed::create([
                    'school_id' => $schoolId,
                    'hostel_room_id' => $room->id,
                    'label' => 'Bed '.$i,
                    'status' => HostelBedStatus::Available->value,
                ]);
            }
        } elseif ($needed < 0) {
            $toRemove = $existing->sortByDesc('id')->take(abs($needed));
            foreach ($toRemove as $bed) {
                if ($bed->status === HostelBedStatus::Occupied) {
                    throw ValidationException::withMessages([
                        'capacity' => ['Cannot reduce capacity below occupied beds. Vacate students first.'],
                    ]);
                }
                $bed->delete();
            }
        }
    }

    public function deleteRoom(HostelRoom $room): void
    {
        $hasOccupied = HostelBed::query()
            ->where('hostel_room_id', $room->id)
            ->where('status', HostelBedStatus::Occupied->value)
            ->exists();

        if ($hasOccupied) {
            throw ValidationException::withMessages([
                'room' => ['Cannot delete a room with occupied beds. Vacate students first.'],
            ]);
        }

        HostelBed::query()->where('hostel_room_id', $room->id)->delete();
        $room->delete();
    }

    public function updateBedStatus(HostelBed $bed, string $status): HostelBed
    {
        if ($status === HostelBedStatus::Available->value && $bed->status === HostelBedStatus::Occupied) {
            throw ValidationException::withMessages([
                'status' => ['Cannot mark an occupied bed as available. Vacate the allocation first.'],
            ]);
        }

        if ($status === HostelBedStatus::Maintenance->value && $bed->status === HostelBedStatus::Occupied) {
            throw ValidationException::withMessages([
                'status' => ['Cannot put an occupied bed on maintenance. Vacate the student first.'],
            ]);
        }

        $bed->update(['status' => $status]);

        return $bed->fresh();
    }

    /** @return Collection<int, HostelBed> */
    public function availableBeds(int $schoolId, ?int $hostelId = null): Collection
    {
        $query = HostelBed::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', HostelBedStatus::Available->value)
            ->with(['room.hostel']);

        if ($hostelId) {
            $query->whereHas('room', fn ($q) => $q->where('hostel_id', $hostelId)->where('is_active', true));
        }

        return $query->orderBy('hostel_room_id')->orderBy('label')->get();
    }

    public function paginateAllocations(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = HostelAllocation::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with([
                'student.section.schoolClass',
                'bed.room.hostel',
            ])
            ->latest('allocated_at');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', HostelAllocationStatus::Active->value);
        }

        if (! empty($filters['hostel_id'])) {
            $query->whereHas('bed.room', fn ($q) => $q->where('hostel_id', $filters['hostel_id']));
        }

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->whereHas('student', function ($q) use ($term) {
                $q->where('first_name', 'ilike', $term)
                    ->orWhere('last_name', 'ilike', $term)
                    ->orWhere('admission_number', 'ilike', $term);
            });
        }

        return $query->paginate($perPage);
    }

    public function allocateStudent(
        School $school,
        Student $student,
        HostelBed $bed,
        User $user,
        array $data = [],
    ): HostelAllocation {
        if ($bed->school_id !== $school->id || $student->school_id !== $school->id) {
            throw new RuntimeException('Student and bed must belong to the same school.');
        }

        if ($bed->status !== HostelBedStatus::Available) {
            throw ValidationException::withMessages([
                'bed' => ['This bed is not available for allocation.'],
            ]);
        }

        $existing = HostelAllocation::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('status', HostelAllocationStatus::Active->value)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'student' => ['This student already has an active hostel allocation. Vacate them first.'],
            ]);
        }

        return DB::transaction(function () use ($school, $student, $bed, $user, $data) {
            $allocation = HostelAllocation::create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'hostel_bed_id' => $bed->id,
                'allocated_at' => $data['allocated_at'] ?? now()->toDateString(),
                'status' => HostelAllocationStatus::Active->value,
                'notes' => $data['notes'] ?? null,
                'allocated_by' => $user->id,
            ]);

            $bed->update(['status' => HostelBedStatus::Occupied->value]);

            return $allocation->load(['student', 'bed.room.hostel']);
        });
    }

    public function vacateAllocation(HostelAllocation $allocation): HostelAllocation
    {
        if ($allocation->status !== HostelAllocationStatus::Active) {
            throw ValidationException::withMessages([
                'allocation' => ['This allocation is already vacated.'],
            ]);
        }

        return DB::transaction(function () use ($allocation) {
            $allocation->update([
                'status' => HostelAllocationStatus::Vacated->value,
                'vacated_at' => now()->toDateString(),
            ]);

            $bed = $allocation->bed;
            if ($bed) {
                $bed->update(['status' => HostelBedStatus::Available->value]);
            }

            return $allocation->fresh(['student', 'bed.room.hostel']);
        });
    }

    /**
     * @param  array{student_id: int, hostel_bed_id: int, allocated_at: string, status: string, vacated_at?: string|null, notes?: string|null}  $data
     */
    public function updateAllocation(School $school, HostelAllocation $allocation, array $data): HostelAllocation
    {
        $newStudentId = (int) $data['student_id'];
        $newBedId = (int) $data['hostel_bed_id'];
        $newStatus = $data['status'] ?? $allocation->status->value;
        $willBeActive = $newStatus === HostelAllocationStatus::Active->value;

        if ($willBeActive) {
            $duplicate = HostelAllocation::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('student_id', $newStudentId)
                ->where('status', HostelAllocationStatus::Active->value)
                ->where('id', '!=', $allocation->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'student' => ['This student already has an active hostel allocation.'],
                ]);
            }
        }

        $newBed = HostelBed::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->findOrFail($newBedId);

        if ($willBeActive && $newBed->id !== $allocation->hostel_bed_id && $newBed->status !== HostelBedStatus::Available) {
            throw ValidationException::withMessages([
                'bed' => ['The selected bed is not available.'],
            ]);
        }

        return DB::transaction(function () use ($allocation, $newStudentId, $newBedId, $newBed, $willBeActive, $data) {
            $wasActive = $allocation->status === HostelAllocationStatus::Active;
            $oldBed = $allocation->bed;

            if ($wasActive && $oldBed && ($newBedId !== $oldBed->id || ! $willBeActive)) {
                $oldBed->update(['status' => HostelBedStatus::Available->value]);
            }

            if ($willBeActive) {
                $newBed->update(['status' => HostelBedStatus::Occupied->value]);
            }

            $allocation->update([
                'student_id' => $newStudentId,
                'hostel_bed_id' => $newBedId,
                'allocated_at' => $data['allocated_at'],
                'status' => $willBeActive
                    ? HostelAllocationStatus::Active->value
                    : HostelAllocationStatus::Vacated->value,
                'vacated_at' => $willBeActive
                    ? null
                    : ($data['vacated_at'] ?? now()->toDateString()),
                'notes' => $data['notes'] ?? null,
            ]);

            return $allocation->fresh(['student.section.schoolClass', 'bed.room.hostel']);
        });
    }

    public function deleteAllocation(HostelAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation) {
            if ($allocation->status === HostelAllocationStatus::Active) {
                $bed = $allocation->bed;
                if ($bed) {
                    $bed->update(['status' => HostelBedStatus::Available->value]);
                }
            }

            $allocation->delete();
        });
    }

    /** @return Collection<int, Student> */
    public function studentChoicesForAllocation(int $schoolId, ?int $includeStudentId = null): Collection
    {
        $students = $this->studentsWithoutHostel($schoolId);

        if ($includeStudentId && ! $students->contains('id', $includeStudentId)) {
            $extra = Student::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->with('section.schoolClass')
                ->find($includeStudentId);

            if ($extra) {
                $students->prepend($extra);
            }
        }

        return $students;
    }

    /** @return Collection<int, HostelBed> */
    public function bedChoicesForAllocation(int $schoolId, ?int $hostelId = null, ?int $includeBedId = null): Collection
    {
        $beds = $this->availableBeds($schoolId, $hostelId);

        if ($includeBedId && ! $beds->contains('id', $includeBedId)) {
            $extra = HostelBed::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->with(['room.hostel'])
                ->find($includeBedId);

            if ($extra) {
                $beds->prepend($extra);
            }
        }

        return $beds;
    }

    public function studentsWithoutHostel(int $schoolId): Collection
    {
        $allocatedIds = HostelAllocation::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', HostelAllocationStatus::Active->value)
            ->pluck('student_id');

        return Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereNotIn('id', $allocatedIds)
            ->with('section.schoolClass')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    public function findByUuid(string $modelClass, string $uuid, int $schoolId): ?Model
    {
        return $modelClass::withoutGlobalScopes()
            ->where('uuid', $uuid)
            ->where('school_id', $schoolId)
            ->first();
    }
}
