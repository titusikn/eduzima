<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Services\ParentPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Attendance')]
class ParentAttendance extends Component
{
    use ManagesParentChild;

    public string $period = 'month';

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function render(ParentPortalService $portal): mixed
    {
        $from = match ($this->period) {
            'term' => now()->startOfYear(),
            default => now()->startOfMonth(),
        };

        $data = $portal->attendanceByChild($this->scopedStudentIds(), $from, now());

        return view('livewire.parent.parent-attendance', [
            'attendance' => $data,
            'children' => $this->children(),
        ]);
    }
}
