<?php

namespace App\Livewire\Platform;

use App\Services\PlatformActivityLogService;
use App\Services\PlatformSchedulerService;
use App\Services\SchedulerMessageTemplateService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Scheduled Jobs')]
class PlatformSchedulerIndex extends Component
{
    public bool $masterEnabled = true;

    public ?string $editingProfile = null;

    /** @var array<string, string> */
    public array $messageForm = [];

    public function mount(PlatformSchedulerService $scheduler): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->masterEnabled = $scheduler->isMasterEnabled();
    }

    public function toggleMaster(PlatformSchedulerService $scheduler, PlatformActivityLogService $activityLog): void
    {
        $this->masterEnabled = ! $this->masterEnabled;
        $scheduler->setMasterEnabled($this->masterEnabled);
        $activityLog->log($this->masterEnabled
            ? 'Enabled platform master scheduler'
            : 'Paused platform master scheduler');

        $this->dispatch('toast', type: 'success', message: $this->masterEnabled
            ? 'Platform scheduler enabled. Jobs will run on their schedules.'
            : 'Platform scheduler paused. No automated jobs will execute.');
    }

    public function enableJob(string $key, PlatformSchedulerService $scheduler, PlatformActivityLogService $activityLog): void
    {
        $job = $scheduler->toggleJob($key, true);
        $activityLog->log("Enabled scheduled job: {$job->name}", $job);

        $this->dispatch('toast', type: 'success', message: "“{$job->name}” has been enabled.");
    }

    public function disableJob(string $key, PlatformSchedulerService $scheduler, PlatformActivityLogService $activityLog): void
    {
        $job = $scheduler->toggleJob($key, false);
        $activityLog->log("Disabled scheduled job: {$job->name}", $job);

        $this->dispatch('toast', type: 'success', message: "“{$job->name}” has been disabled.");
    }

    public function runNow(string $key, PlatformSchedulerService $scheduler, PlatformActivityLogService $activityLog): void
    {
        $run = $scheduler->runNow($key);

        if (! $run) {
            $this->dispatch('toast', type: 'error', message: 'Could not run job. Ensure scheduler tables are migrated.');

            return;
        }

        $type = match ($run->status) {
            'success' => 'success',
            'failed' => 'error',
            default => 'info',
        };

        $activityLog->log("Ran scheduled job manually: {$run->job_key}", null, ['status' => $run->status]);

        $this->dispatch('toast', type: $type, message: $run->message ?? 'Job finished.');
    }

    public function syncRegistry(PlatformSchedulerService $scheduler, PlatformActivityLogService $activityLog): void
    {
        $scheduler->syncRegistry();
        $activityLog->log('Synced platform scheduled job registry from configuration');
        $this->dispatch('toast', type: 'success', message: 'Job registry synced from configuration.');
    }

    public function editMessages(string $profileKey, SchedulerMessageTemplateService $templates): void
    {
        $this->editingProfile = $profileKey;
        $this->messageForm = $templates->get($profileKey);
    }

    public function cancelMessageEdit(): void
    {
        $this->editingProfile = null;
        $this->messageForm = [];
    }

    public function saveMessages(SchedulerMessageTemplateService $templates, PlatformActivityLogService $activityLog): void
    {
        if (! $this->editingProfile) {
            return;
        }

        $this->validate([
            'messageForm' => 'required|array',
            'messageForm.*' => 'required|string|max:5000',
        ]);

        $templates->save($this->editingProfile, $this->messageForm);

        $profileLabel = config("scheduler.message_profiles.{$this->editingProfile}.label", 'Messages');
        $activityLog->log("Updated scheduler message templates: {$profileLabel}", null, ['profile' => $this->editingProfile]);
        $this->editingProfile = null;
        $this->messageForm = [];

        $this->dispatch('toast', type: 'success', message: "“{$profileLabel}” templates saved.");
    }

    public function resetMessages(string $profileKey, SchedulerMessageTemplateService $templates, PlatformActivityLogService $activityLog): void
    {
        $defaults = config("scheduler.message_profiles.{$profileKey}.defaults", []);
        $this->messageForm = $defaults;
        $templates->save($profileKey, $defaults);

        $profileLabel = config("scheduler.message_profiles.{$profileKey}.label", $profileKey);
        $activityLog->log("Reset scheduler message templates to defaults: {$profileLabel}", null, ['profile' => $profileKey]);
        $this->dispatch('toast', type: 'success', message: 'Message templates reset to defaults.');
    }

    public function render(
        PlatformSchedulerService $scheduler,
        SchedulerMessageTemplateService $templates,
    ) {
        return view('livewire.platform.platform-scheduler-index', [
            'overview' => $scheduler->overview(),
            'jobs' => $scheduler->jobsWithStats(),
            'messageProfileByJob' => $scheduler->jobsWithStats()->mapWithKeys(
                fn ($job) => [$job->key => $templates->profileForJob($job->key)]
            ),
            'recentActivity' => $scheduler->recentActivity(20),
            'messageProfiles' => $templates->profiles(),
            'profileFields' => $this->editingProfile
                ? $templates->fieldsForProfile($this->editingProfile)
                : [],
        ]);
    }
}
