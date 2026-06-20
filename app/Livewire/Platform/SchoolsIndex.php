<?php

namespace App\Livewire\Platform;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Services\PlatformActivityLogService;
use App\Services\SubscriptionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Schools')]
class SchoolsIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('schools.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function suspend(string $uuid, SubscriptionService $subscriptions, PlatformActivityLogService $activityLog): void
    {
        $school = School::where('uuid', $uuid)->firstOrFail();
        $subscriptions->suspendSchool($school);
        $activityLog->log("Suspended school: {$school->name}", $school);
        $this->dispatch('toast', type: 'success', message: 'School suspended.');
    }

    public function reactivate(string $uuid, SubscriptionService $subscriptions, PlatformActivityLogService $activityLog): void
    {
        $school = School::where('uuid', $uuid)->firstOrFail();
        $subscriptions->reactivateSchool($school);
        $activityLog->log("Reactivated school: {$school->name}", $school);
        $this->dispatch('toast', type: 'success', message: 'School reactivated.');
    }

    public function switchTo(string $uuid, PlatformActivityLogService $activityLog): void
    {
        $school = School::where('uuid', $uuid)->firstOrFail();
        session(['branding_school_id' => $school->id]);
        $activityLog->log("Switched platform context to school: {$school->name}", $school);
        $this->redirect(route('admin.dashboard'), navigate: true);
    }

    public function render()
    {
        $query = School::with(['subscriptionPlan', 'activeSubscription.subscriptionPlan']);

        if ($this->search) {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'ilike', $term)
                    ->orWhere('email', 'ilike', $term)
                    ->orWhere('slug', 'ilike', $term);
            });
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        return view('livewire.platform.schools-index', [
            'schools' => $query->orderBy('name')->paginate(12),
            'statuses' => SchoolStatus::cases(),
        ]);
    }
}
