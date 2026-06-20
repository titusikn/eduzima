<?php

namespace App\Services;

use App\Models\PlatformScheduledJob;
use App\Models\PlatformScheduledJobRun;
use App\Models\PlatformSetting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformSchedulerService
{
    public const MASTER_KEY = 'scheduler.master_enabled';

    public function syncRegistry(): void
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return;
        }

        foreach (config('scheduler.jobs', []) as $key => $definition) {
            $scheduleTime = $this->resolveScheduleTime($definition);

            PlatformScheduledJob::query()->updateOrCreate(
                ['key' => $key],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'] ?? null,
                    'category' => $definition['category'] ?? 'maintenance',
                    'command' => $definition['command'],
                    'schedule_type' => $definition['schedule_type'] ?? 'daily_at',
                    'schedule_time' => $scheduleTime,
                ],
            );
        }
    }

    public function registerSchedule(Schedule $schedule): void
    {
        if (Schema::hasTable('platform_scheduled_jobs')) {
            $this->syncRegistry();
            $jobs = PlatformScheduledJob::query()->orderBy('category')->orderBy('name')->get();
        } else {
            $jobs = $this->jobsFromConfig();
        }

        foreach ($jobs as $job) {
            if ($job->schedule_type !== 'daily_at' || ! $job->schedule_time) {
                continue;
            }

            $key = $job->key;

            $schedule->command($job->command)
                ->dailyAt($job->schedule_time)
                ->withoutOverlapping()
                ->onOneServer()
                ->name($key)
                ->when(fn (): bool => $this->shouldRunScheduled($key));
        }
    }

    public function isMasterEnabled(): bool
    {
        if (! Schema::hasTable('platform_settings')) {
            return true;
        }

        return (bool) PlatformSetting::getValue(self::MASTER_KEY, true);
    }

    public function setMasterEnabled(bool $enabled): void
    {
        if (! Schema::hasTable('platform_settings')) {
            return;
        }

        PlatformSetting::setValue(self::MASTER_KEY, $enabled);
    }

    public function isEnabled(string $key): bool
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return true;
        }

        $job = PlatformScheduledJob::query()->where('key', $key)->first();

        return $job?->is_enabled ?? true;
    }

    public function shouldRunScheduled(string $key): bool
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return true;
        }

        return $this->isMasterEnabled() && $this->isEnabled($key);
    }

    public function toggleJob(string $key, bool $enabled): PlatformScheduledJob
    {
        $job = PlatformScheduledJob::query()->where('key', $key)->firstOrFail();
        $job->update(['is_enabled' => $enabled]);

        return $job->fresh();
    }

    public function runNow(string $key): ?PlatformScheduledJobRun
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return null;
        }

        $job = PlatformScheduledJob::query()->where('key', $key)->firstOrFail();

        if (! $this->isMasterEnabled()) {
            return $this->recordRun($job, 'skipped', 'Scheduler master switch is off.', 0, null, true);
        }

        if (! $job->is_enabled) {
            return $this->recordRun($job, 'skipped', 'Job is disabled.', 0, null, true);
        }

        $start = microtime(true);

        try {
            $exitCode = Artisan::call($job->command);
            $output = trim(Artisan::output());
            $durationMs = (int) round((microtime(true) - $start) * 1000);

            if ($exitCode !== 0) {
                return $this->recordRun($job, 'failed', $output ?: 'Command exited with code '.$exitCode, $durationMs, null, true);
            }

            // Command may have recorded its own run; refresh and add manual flag if needed
            $job->refresh();
            $latest = $job->runs()->latest('id')->first();

            if ($latest && $latest->created_at?->isAfter(now()->subSeconds(5)) && ! $latest->manual) {
                $latest->update(['manual' => true]);

                return $latest->fresh();
            }

            return $this->recordRun($job, 'success', $output ?: 'Completed successfully.', $durationMs, null, true);
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $start) * 1000);

            return $this->recordRun($job, 'failed', $e->getMessage(), $durationMs, null, true);
        }
    }

    public function recordRun(
        PlatformScheduledJob|string $job,
        string $status,
        ?string $message = null,
        ?int $durationMs = null,
        ?array $stats = null,
        bool $manual = false,
    ): ?PlatformScheduledJobRun {
        if (! Schema::hasTable('platform_scheduled_jobs') || ! Schema::hasTable('platform_scheduled_job_runs')) {
            return null;
        }

        $jobModel = is_string($job)
            ? PlatformScheduledJob::query()->where('key', $job)->firstOrFail()
            : $job;

        return DB::transaction(function () use ($jobModel, $status, $message, $durationMs, $stats, $manual) {
            $jobModel->increment('run_count');

            match ($status) {
                'success' => $jobModel->increment('success_count'),
                'failed' => $jobModel->increment('failure_count'),
                'skipped' => $jobModel->increment('skipped_count'),
                default => null,
            };

            $jobModel->update([
                'last_run_at' => now(),
                'last_run_status' => $status,
                'last_run_message' => $message,
                'last_duration_ms' => $durationMs,
            ]);

            return PlatformScheduledJobRun::query()->create([
                'platform_scheduled_job_id' => $jobModel->id,
                'status' => $status,
                'message' => $message,
                'duration_ms' => $durationMs,
                'stats' => $stats,
                'manual' => $manual,
            ]);
        });
    }

    /** @return array<string, mixed> */
    public function overview(): array
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return [
                'master_enabled' => true,
                'total_jobs' => count(config('scheduler.jobs', [])),
                'enabled_jobs' => count(config('scheduler.jobs', [])),
                'disabled_jobs' => 0,
                'runs_today' => 0,
                'success_today' => 0,
                'failed_today' => 0,
                'skipped_today' => 0,
                'total_runs' => 0,
                'total_success' => 0,
                'total_failed' => 0,
            ];
        }

        $this->syncRegistry();

        $jobs = PlatformScheduledJob::query()->get();
        $todayRuns = PlatformScheduledJobRun::query()->whereDate('created_at', today());

        return [
            'master_enabled' => $this->isMasterEnabled(),
            'total_jobs' => $jobs->count(),
            'enabled_jobs' => $jobs->where('is_enabled', true)->count(),
            'disabled_jobs' => $jobs->where('is_enabled', false)->count(),
            'runs_today' => (clone $todayRuns)->count(),
            'success_today' => (clone $todayRuns)->where('status', 'success')->count(),
            'failed_today' => (clone $todayRuns)->where('status', 'failed')->count(),
            'skipped_today' => (clone $todayRuns)->where('status', 'skipped')->count(),
            'total_runs' => (int) $jobs->sum('run_count'),
            'total_success' => (int) $jobs->sum('success_count'),
            'total_failed' => (int) $jobs->sum('failure_count'),
        ];
    }

    /** @return Collection<int, PlatformScheduledJob> */
    public function jobsWithStats(): Collection
    {
        if (! Schema::hasTable('platform_scheduled_jobs')) {
            return collect();
        }

        $this->syncRegistry();

        return PlatformScheduledJob::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    public function recentActivity(int $limit = 15): Collection
    {
        if (! Schema::hasTable('platform_scheduled_job_runs')) {
            return collect();
        }

        return PlatformScheduledJobRun::query()
            ->with('job')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    protected function resolveScheduleTime(array $definition): string
    {
        if (! empty($definition['schedule_config_key'])) {
            $time = config($definition['schedule_config_key']);

            if (is_string($time) && $time !== '') {
                return $time;
            }
        }

        return $definition['default_time'] ?? '00:00';
    }

    /** @return Collection<int, object{key: string, command: string, schedule_type: string, schedule_time: string, is_enabled: bool}> */
    protected function jobsFromConfig(): Collection
    {
        return collect(config('scheduler.jobs', []))->map(function (array $definition, string $key) {
            return (object) [
                'key' => $key,
                'command' => $definition['command'],
                'schedule_type' => $definition['schedule_type'] ?? 'daily_at',
                'schedule_time' => $this->resolveScheduleTime($definition),
                'is_enabled' => true,
            ];
        });
    }
}
