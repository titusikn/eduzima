<?php

namespace App\Livewire\Admin;

use App\Enums\HostelAllocationStatus;
use App\Enums\HostelBedStatus;
use App\Enums\HostelGender;
use App\Enums\HostelRoomType;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\HostelRoom;
use App\Models\Student;
use App\Services\HostelService;
use App\Services\SchoolSettingsService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Hostel Management')]
class HostelManagement extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public ?int $hostelFilter = null;

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $search = '';

    public string $allocationStatusFilter = 'active';

    // Hostel form
    public string $hst_name = '';

    public string $hst_code = '';

    public string $hst_gender = 'mixed';

    public string $hst_address = '';

    public string $hst_description = '';

    public string $hst_warden_name = '';

    public string $hst_warden_phone = '';

    public bool $hst_active = true;

    // Room form
    public ?int $rm_hostel_id = null;

    public string $rm_room_number = '';

    public string $rm_floor = '';

    public string $rm_type = 'dormitory';

    public string $rm_capacity = '4';

    public string $rm_notes = '';

    public bool $rm_active = true;

    // Allocation form
    public ?int $alloc_student_id = null;

    public ?int $alloc_bed_id = null;

    public string $alloc_date = '';

    public string $alloc_notes = '';

    public string $alloc_status = 'active';

    public string $alloc_vacated_date = '';

    public ?string $viewingRoomUuid = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('hostel.view'), 403);
        $this->alloc_date = now()->format('Y-m-d');
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->cancelForm();
    }

    public function updatedHostelFilter(): void
    {
        $this->resetPage();
        $this->rm_hostel_id = $this->hostelFilter;
    }

    public function openCreateForm(): void
    {
        $this->resetFormState();
        $this->showForm = true;
        if ($this->tab === 'rooms' && $this->hostelFilter) {
            $this->rm_hostel_id = $this->hostelFilter;
        }
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->resetFormState();
    }

    public function save(HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context.');

            return;
        }

        match ($this->tab) {
            'hostels' => $this->saveHostel($service, $school),
            'rooms' => $this->saveRoom($service, $school),
            'allocations' => $this->saveAllocation($service, $school),
            default => null,
        };
    }

    public function editHostel(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $hostel = $service->findByUuid(Hostel::class, $uuid, $school->id);
        abort_unless($hostel, 404);

        $this->populateHostelForm($hostel);
        $this->tab = 'hostels';
        $this->showForm = true;
    }

    public function deleteHostel(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $hostel = $service->findByUuid(Hostel::class, $uuid, $school->id);
        abort_unless($hostel, 404);

        try {
            $service->deleteHostel($hostel);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first());

            throw $e;
        }

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }
        if ($this->hostelFilter === $hostel->id) {
            $this->hostelFilter = null;
        }

        $this->dispatch('toast', type: 'success', message: 'Hostel removed.');
    }

    public function editRoom(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $room = $service->findByUuid(HostelRoom::class, $uuid, $school->id);
        abort_unless($room, 404);

        $this->populateRoomForm($room);
        $this->hostelFilter = $room->hostel_id;
        $this->tab = 'rooms';
        $this->showForm = true;
    }

    public function deleteRoom(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $room = $service->findByUuid(HostelRoom::class, $uuid, $school->id);
        abort_unless($room, 404);

        try {
            $service->deleteRoom($room);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first());

            throw $e;
        }

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        $this->dispatch('toast', type: 'success', message: 'Room removed.');
    }

    public function viewRoomBeds(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $room = $service->findByUuid(HostelRoom::class, $uuid, $school->id);
        abort_unless($room, 404);

        $this->hostelFilter = $room->hostel_id;
        $this->tab = 'rooms';
        $this->viewingRoomUuid = $uuid;
    }

    public function closeRoomBeds(): void
    {
        $this->viewingRoomUuid = null;
    }

    public function setBedStatus(string $bedUuid, string $status, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $bed = $service->findByUuid(HostelBed::class, $bedUuid, $school->id);
        abort_unless($bed, 404);

        try {
            $service->updateBedStatus($bed, $status);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first());

            throw $e;
        }

        $this->dispatch('toast', type: 'success', message: 'Bed status updated.');
    }

    public function vacateAllocation(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $allocation = $service->findByUuid(HostelAllocation::class, $uuid, $school->id);
        abort_unless($allocation, 404);

        $service->vacateAllocation($allocation);
        $this->dispatch('toast', type: 'success', message: 'Student vacated from hostel.');
    }

    public function editAllocation(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $allocation = $service->findByUuid(HostelAllocation::class, $uuid, $school->id);
        abort_unless($allocation, 404);

        $allocation->load(['student', 'bed.room']);
        $this->populateAllocationForm($allocation);
        $this->tab = 'allocations';
        $this->showForm = true;

        if ($allocation->bed?->room?->hostel_id) {
            $this->hostelFilter = $allocation->bed->room->hostel_id;
        }
    }

    public function deleteAllocation(string $uuid, HostelService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManage(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $allocation = $service->findByUuid(HostelAllocation::class, $uuid, $school->id);
        abort_unless($allocation, 404);

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        $service->deleteAllocation($allocation);
        $this->dispatch('toast', type: 'success', message: 'Allocation deleted.');
    }

    protected function saveHostel(HostelService $service, $school): void
    {
        try {
            $this->validate([
                'hst_name' => 'required|string|max:150',
                'hst_code' => [
                    'required',
                    'string',
                    'max:32',
                    Rule::unique('hostels', 'code')
                        ->where(fn ($q) => $q->where('school_id', $school->id))
                        ->ignore(
                            $this->editingUuid
                                ? Hostel::withoutGlobalScopes()->where('uuid', $this->editingUuid)->value('id')
                                : null
                        ),
                ],
                'hst_gender' => 'required|in:male,female,mixed',
            ], [
                'hst_name.required' => 'Enter hostel name.',
                'hst_code.required' => 'Enter hostel code.',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Validation failed.');

            throw $e;
        }

        $hostel = $this->editingUuid ? $service->findByUuid(Hostel::class, $this->editingUuid, $school->id) : null;

        $service->saveHostel($school, [
            'name' => $this->hst_name,
            'code' => $this->hst_code,
            'gender' => $this->hst_gender,
            'address' => $this->hst_address,
            'description' => $this->hst_description,
            'warden_name' => $this->hst_warden_name,
            'warden_phone' => $this->hst_warden_phone,
            'is_active' => $this->hst_active,
        ], $hostel);

        $this->cancelForm();
        $this->dispatch('toast', type: 'success', message: $hostel ? 'Hostel updated.' : 'Hostel created.');
    }

    protected function saveRoom(HostelService $service, $school): void
    {
        try {
            $this->validate([
                'rm_hostel_id' => [
                    'required',
                    'integer',
                    Rule::exists('hostels', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
                ],
                'rm_room_number' => 'required|string|max:32',
                'rm_capacity' => 'required|integer|min:1|max:50',
                'rm_type' => 'required|string',
            ], [
                'rm_hostel_id.required' => 'Select a hostel.',
                'rm_room_number.required' => 'Enter room number.',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Validation failed.');

            throw $e;
        }

        $hostel = Hostel::withoutGlobalScopes()->findOrFail($this->rm_hostel_id);
        $room = $this->editingUuid ? $service->findByUuid(HostelRoom::class, $this->editingUuid, $school->id) : null;

        try {
            $service->saveRoom($school, $hostel, [
                'room_number' => $this->rm_room_number,
                'floor' => $this->rm_floor,
                'room_type' => $this->rm_type,
                'capacity' => (int) $this->rm_capacity,
                'notes' => $this->rm_notes,
                'is_active' => $this->rm_active,
            ], $room);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Could not save room.');

            throw $e;
        }

        $this->hostelFilter = $hostel->id;
        $this->cancelForm();
        $this->dispatch('toast', type: 'success', message: $room ? 'Room updated.' : 'Room created with beds.');
    }

    protected function saveAllocation(HostelService $service, $school): void
    {
        $rules = [
            'alloc_student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
            ],
            'alloc_bed_id' => [
                'required',
                'integer',
                Rule::exists('hostel_beds', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
            ],
            'alloc_date' => 'required|date',
            'alloc_status' => 'required|in:active,vacated',
        ];

        if ($this->alloc_status === 'vacated') {
            $rules['alloc_vacated_date'] = 'required|date|after_or_equal:alloc_date';
        }

        try {
            $this->validate($rules, [
                'alloc_student_id.required' => 'Select a student.',
                'alloc_bed_id.required' => 'Select a bed.',
                'alloc_vacated_date.required' => 'Enter vacated date.',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Validation failed.');

            throw $e;
        }

        $payload = [
            'student_id' => (int) $this->alloc_student_id,
            'hostel_bed_id' => (int) $this->alloc_bed_id,
            'allocated_at' => $this->alloc_date,
            'status' => $this->alloc_status,
            'vacated_at' => $this->alloc_status === 'vacated' ? $this->alloc_vacated_date : null,
            'notes' => $this->alloc_notes,
        ];

        try {
            if ($this->editingUuid) {
                $allocation = $service->findByUuid(HostelAllocation::class, $this->editingUuid, $school->id);
                abort_unless($allocation, 404);
                $service->updateAllocation($school, $allocation, $payload);
                $message = 'Allocation updated.';
            } else {
                if ($this->alloc_status === 'vacated') {
                    throw ValidationException::withMessages([
                        'alloc_status' => ['New allocations must be active. Use vacated date when editing an existing record.'],
                    ]);
                }

                $student = Student::withoutGlobalScopes()->findOrFail($this->alloc_student_id);
                $bed = HostelBed::withoutGlobalScopes()->findOrFail($this->alloc_bed_id);
                $service->allocateStudent($school, $student, $bed, auth()->user(), [
                    'allocated_at' => $this->alloc_date,
                    'notes' => $this->alloc_notes,
                ]);
                $message = 'Student allocated to bed.';
            }
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Allocation failed.');

            throw $e;
        }

        $this->cancelForm();
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render(HostelService $service, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();
        $hostelsList = $school
            ? Hostel::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('name')->get()
            : collect();

        $viewingRoom = null;
        if ($school && $this->viewingRoomUuid) {
            $viewingRoom = $service->findByUuid(HostelRoom::class, $this->viewingRoomUuid, $school->id);
            $viewingRoom?->load(['beds', 'hostel']);
        }

        return view('livewire.admin.hostel-management', [
            'activeSchool' => $school,
            'overview' => $school ? $service->overview($school->id) : [],
            'hostels' => $school && $this->tab === 'hostels'
                ? $service->paginateHostels($school->id)
                : null,
            'rooms' => $school && $this->tab === 'rooms'
                ? $service->paginateRooms($school->id, $this->hostelFilter)
                : null,
            'allocations' => $school && $this->tab === 'allocations'
                ? $service->paginateAllocations($school->id, [
                    'status' => $this->allocationStatusFilter,
                    'hostel_id' => $this->hostelFilter,
                    'search' => $this->search,
                ])
                : null,
            'hostelsList' => $hostelsList,
            'allocationBeds' => $school
                ? $service->bedChoicesForAllocation($school->id, $this->hostelFilter, $this->alloc_bed_id)
                : collect(),
            'allocationStudents' => $school
                ? $service->studentChoicesForAllocation($school->id, $this->alloc_student_id)
                : collect(),
            'viewingRoom' => $viewingRoom,
            'genders' => HostelGender::cases(),
            'roomTypes' => HostelRoomType::cases(),
            'bedStatuses' => HostelBedStatus::cases(),
            'allocationStatuses' => HostelAllocationStatus::cases(),
            'canManage' => $this->canManage(),
        ]);
    }

    protected function canManage(): bool
    {
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->can('hostel.manage'));
    }

    protected function populateHostelForm(Hostel $hostel): void
    {
        $this->editingUuid = $hostel->uuid;
        $this->hst_name = $hostel->name;
        $this->hst_code = $hostel->code;
        $this->hst_gender = $hostel->gender->value;
        $this->hst_address = $hostel->address ?? '';
        $this->hst_description = $hostel->description ?? '';
        $this->hst_warden_name = $hostel->warden_name ?? '';
        $this->hst_warden_phone = $hostel->warden_phone ?? '';
        $this->hst_active = $hostel->is_active;
    }

    protected function populateRoomForm(HostelRoom $room): void
    {
        $this->editingUuid = $room->uuid;
        $this->rm_hostel_id = $room->hostel_id;
        $this->rm_room_number = $room->room_number;
        $this->rm_floor = $room->floor ?? '';
        $this->rm_type = $room->room_type->value;
        $this->rm_capacity = (string) $room->capacity;
        $this->rm_notes = $room->notes ?? '';
        $this->rm_active = $room->is_active;
    }

    protected function resetFormState(): void
    {
        $this->editingUuid = null;
        $this->hst_name = '';
        $this->hst_code = '';
        $this->hst_gender = 'mixed';
        $this->hst_address = '';
        $this->hst_description = '';
        $this->hst_warden_name = '';
        $this->hst_warden_phone = '';
        $this->hst_active = true;
        $this->rm_hostel_id = $this->hostelFilter;
        $this->rm_room_number = '';
        $this->rm_floor = '';
        $this->rm_type = 'dormitory';
        $this->rm_capacity = '4';
        $this->rm_notes = '';
        $this->rm_active = true;
        $this->alloc_student_id = null;
        $this->alloc_bed_id = null;
        $this->alloc_notes = '';
        $this->alloc_date = now()->format('Y-m-d');
        $this->alloc_status = 'active';
        $this->alloc_vacated_date = '';
    }

    protected function populateAllocationForm(HostelAllocation $allocation): void
    {
        $this->editingUuid = $allocation->uuid;
        $this->alloc_student_id = $allocation->student_id;
        $this->alloc_bed_id = $allocation->hostel_bed_id;
        $this->alloc_date = $allocation->allocated_at->format('Y-m-d');
        $this->alloc_vacated_date = $allocation->vacated_at?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->alloc_notes = $allocation->notes ?? '';
        $this->alloc_status = $allocation->status->value;
    }
}
