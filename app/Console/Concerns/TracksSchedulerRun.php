<?php

namespace App\Console\Concerns;

use App\Services\PlatformSchedulerService;

trait TracksSchedulerRun
{
    protected function trackSchedulerJob(string $jobKey, callable $callback): int
    {
        /** @var PlatformSchedulerService $scheduler */
        $scheduler = app(PlatformSchedulerService::class);

        if (! $scheduler->shouldRunScheduled($jobKey)) {
            $scheduler->recordRun($jobKey, 'skipped', 'Job skipped (master switch off or job disabled).');

            $this->warn('Skipped: scheduler job is disabled.');

            return self::SUCCESS;
        }

        $start = microtime(true);

        try {
            $stats = $callback();
            $durationMs = (int) round((microtime(true) - $start) * 1000);
            $message = $this->buildSchedulerMessage($stats);

            $scheduler->recordRun($jobKey, 'success', $message, $durationMs, is_array($stats) ? $stats : null);

            if ($message) {
                $this->info($message);
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $start) * 1000);
            $scheduler->recordRun($jobKey, 'failed', $e->getMessage(), $durationMs);

            throw $e;
        }
    }

    protected function buildSchedulerMessage(mixed $stats): string
    {
        if (! is_array($stats)) {
            return '';
        }

        return collect($stats)
            ->map(fn ($value, $key) => str_replace('_', ' ', (string) $key).': '.$value)
            ->implode(', ');
    }

    protected function jobKeyForSlot(string $prefix, string $slot): string
    {
        return $prefix.'_'.$slot;
    }
}
