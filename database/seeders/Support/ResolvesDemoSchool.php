<?php

namespace Database\Seeders\Support;

use App\Models\School;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

trait ResolvesDemoSchool
{
    protected function resolveSchool(?string $userEmail = null): ?School
    {
        $school = School::query()
            ->where('slug', 'demo-academy')
            ->first()
            ?? School::query()
                ->where('slug', 'sp-demo-academy')
                ->first();

        if ($school) {
            return $school;
        }

        if ($userEmail) {
            $user = User::where('email', $userEmail)->first();
            if ($user?->school_id) {
                return School::find($user->school_id);
            }
        }

        return School::query()->first();
    }

    protected function resolveSection(School $school, ?string $preferredName = 'Section A'): ?Section
    {
        if ($preferredName) {
            $section = Section::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('name', $preferredName)
                ->first();

            if ($section) {
                return $section;
            }
        }

        return Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->first();
    }

    protected function seedInfo(string $message): void
    {
        if (property_exists($this, 'command') && $this->command) {
            $this->command->info($message);
        }
    }

    protected function seedWarn(string $message): void
    {
        if (property_exists($this, 'command') && $this->command) {
            $this->command->warn($message);
        }
    }
}
