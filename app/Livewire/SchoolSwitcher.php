<?php

namespace App\Livewire;

use App\Models\School;
use Livewire\Component;

class SchoolSwitcher extends Component
{
    public ?int $schoolId = null;

    public function mount(): void
    {
        $this->schoolId = session('branding_school_id');

        if (auth()->user()?->isSuperAdmin() && ! $this->schoolId) {
            $demo = School::query()->where('slug', 'demo-academy')->first();
            if ($demo) {
                $this->schoolId = $demo->id;
                session(['branding_school_id' => $demo->id]);
            }
        }
    }

    public function updatedSchoolId(?int $value): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            return;
        }

        if ($value) {
            session(['branding_school_id' => $value]);
        } else {
            session()->forget('branding_school_id');
        }

        $this->redirect(request()->header('Referer', route('platform.dashboard')), navigate: true);
    }

    public function render()
    {
        return view('livewire.school-switcher', [
            'schools' => auth()->user()?->isSuperAdmin()
                ? School::query()->orderBy('name')->get(['id', 'name', 'slug'])
                : collect(),
        ]);
    }
}
