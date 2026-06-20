<?php

namespace Database\Seeders;

use App\Enums\AnnouncementType;
use App\Enums\CommunicationAudience;
use App\Models\School;
use App\Models\User;
use App\Services\CommunicationService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;

class CommunicationSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            return;
        }

        $service = app(CommunicationService::class);
        $service->saveSettings($school, [
            'sms_enabled' => false,
            'email_enabled' => true,
            'whatsapp_enabled' => false,
        ]);

        $sender = User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'school-admin'))
            ->first();

        if (! $sender) {
            return;
        }

        $existing = \App\Models\SchoolAnnouncement::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('title', 'PTA Meeting — Term 2')
            ->exists();

        if (! $existing) {
            $service->createAndSend($school, [
                'type' => AnnouncementType::Pta->value,
                'title' => 'PTA Meeting — Term 2',
                'body' => 'All parents are invited to the PTA meeting on Friday at 10:00 AM in the school hall. Please arrive 15 minutes early.',
                'channels' => ['database', 'mail'],
                'audience' => CommunicationAudience::AllParents->value,
            ], $sender);
        }

        $existingEvent = \App\Models\SchoolAnnouncement::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('title', 'Inter-House Sports Day')
            ->exists();

        if (! $existingEvent) {
            $service->createAndSend($school, [
                'type' => AnnouncementType::Event->value,
                'title' => 'Inter-House Sports Day',
                'body' => 'Students should come in house colours. Parents welcome to cheer from the stands.',
                'channels' => ['database', 'mail'],
                'audience' => CommunicationAudience::Everyone->value,
                'event_starts_at' => now()->addWeeks(2)->setTime(9, 0),
                'event_location' => 'School sports field',
            ], $sender);
        }

        $this->seedInfo("CommunicationSeeder: demo campaigns for {$school->name}.");
    }
}
