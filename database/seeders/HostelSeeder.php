<?php

namespace Database\Seeders;

use App\Enums\HostelBedStatus;
use App\Enums\HostelGender;
use App\Models\Hostel;
use App\Models\HostelBed;
use App\Models\HostelRoom;
use App\Models\School;
use App\Models\Student;
use App\Services\HostelService;
use Illuminate\Database\Seeder;

class HostelSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'demo-academy')->first();
        if (! $school) {
            return;
        }

        $boys = Hostel::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'BOYS'],
            [
                'name' => 'Boys Hostel',
                'gender' => HostelGender::Male->value,
                'address' => 'North wing, main campus',
                'warden_name' => 'Mr. Adebayo',
                'is_active' => true,
            ]
        );

        $girls = Hostel::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'GIRLS'],
            [
                'name' => 'Girls Hostel',
                'gender' => HostelGender::Female->value,
                'address' => 'South wing, main campus',
                'warden_name' => 'Mrs. Okonkwo',
                'is_active' => true,
            ]
        );

        $service = app(HostelService::class);

        foreach ([$boys, $girls] as $hostel) {
            foreach (['101', '102', '201'] as $i => $roomNumber) {
                $room = HostelRoom::withoutGlobalScopes()->firstOrCreate(
                    ['hostel_id' => $hostel->id, 'room_number' => $roomNumber],
                    [
                        'school_id' => $school->id,
                        'floor' => $i < 2 ? 'Ground' : '1st',
                        'room_type' => 'dormitory',
                        'capacity' => 4,
                        'is_active' => true,
                    ]
                );

                $service->syncBedsForRoom($room, $room->capacity, $school->id);
            }
        }

        $student = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('id')
            ->first();

        $bed = HostelBed::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('status', HostelBedStatus::Available->value)
            ->first();

        if ($student && $bed && ! $student->activeHostelAllocation) {
            $admin = $school->users()->first();
            if ($admin) {
                $service->allocateStudent($school, $student, $bed, $admin, [
                    'allocated_at' => now()->toDateString(),
                    'notes' => 'Demo allocation',
                ]);
            }
        }
    }
}
