<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Scheduled jobs</h2>
            <p class="text-sm text-slate-500">Manage automated platform tasks, monitor activity, and control server load</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="syncRegistry" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">
                Sync registry
            </button>
            <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold {{ $masterEnabled ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200' : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200' }}">
                <input type="checkbox" wire:change="toggleMaster" @checked($masterEnabled) class="rounded border-slate-300 text-indigo-600">
                Master scheduler {{ $masterEnabled ? 'ON' : 'OFF' }}
            </label>
        </div>
    </div>

    @unless($overview['master_enabled'])
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
        The master scheduler is <strong>paused</strong>. All automated jobs are disabled until you turn it back on. Manual “Run now” is also blocked.
    </div>
    @endunless

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
        @foreach([
            ['label' => 'Total jobs', 'value' => $overview['total_jobs'], 'color' => 'slate'],
            ['label' => 'Enabled', 'value' => $overview['enabled_jobs'], 'color' => 'emerald'],
            ['label' => 'Disabled', 'value' => $overview['disabled_jobs'], 'color' => 'rose'],
            ['label' => 'Runs today', 'value' => $overview['runs_today'], 'color' => 'indigo'],
            ['label' => 'Success today', 'value' => $overview['success_today'], 'color' => 'emerald'],
            ['label' => 'Failed today', 'value' => $overview['failed_today'], 'color' => 'rose'],
            ['label' => 'Skipped today', 'value' => $overview['skipped_today'], 'color' => 'amber'],
            ['label' => 'All-time runs', 'value' => number_format($overview['total_runs']), 'color' => 'violet'],
        ] as $stat)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 xl:col-span-1">
            <p class="text-xs font-medium uppercase text-slate-500">{{ $stat['label'] }}</p>
            <p class="mt-1 text-xl font-bold text-{{ $stat['color'] }}-600">{{ $stat['value'] }}</p>
        </div>
        @endforeach
    </div>

    <div class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <h3 class="font-semibold">Registered jobs</h3>
            <p class="text-xs text-slate-500">Requires <code class="rounded bg-slate-100 px-1 dark:bg-slate-800">php artisan schedule:run</code> every minute in production (or <code class="rounded bg-slate-100 px-1 dark:bg-slate-800">schedule:work</code> locally).</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Job</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Category</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Schedule</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Activity</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Last run</th>
                        <th class="px-4 py-3 text-right font-semibold text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($jobs as $job)
                    @php $profileKey = $messageProfileByJob[$job->key] ?? null; @endphp
                    <tr class="{{ ! $job->is_enabled ? 'bg-slate-50/80 dark:bg-slate-800/30' : '' }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $job->name }}</p>
                            <p class="mt-0.5 max-w-md text-xs text-slate-500">{{ $job->description }}</p>
                            <p class="mt-1 font-mono text-[10px] text-slate-400">{{ $job->command }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $job->categoryLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $job->scheduleLabel() }}</td>
                        <td class="px-4 py-3">
                            @if($job->is_enabled)
                                <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200">Enabled</span>
                            @else
                                <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800 dark:bg-rose-900 dark:text-rose-200">Disabled</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p><span class="text-slate-500">Runs:</span> {{ number_format($job->run_count) }}</p>
                            <p class="text-emerald-600">OK: {{ number_format($job->success_count) }}</p>
                            <p class="text-rose-600">Fail: {{ number_format($job->failure_count) }}</p>
                            <p class="text-amber-600">Skip: {{ number_format($job->skipped_count) }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            @if($job->last_run_at)
                                <p>{{ $job->last_run_at->format('M d, Y H:i') }}</p>
                                <p class="capitalize {{ $job->last_run_status === 'success' ? 'text-emerald-600' : ($job->last_run_status === 'failed' ? 'text-rose-600' : 'text-amber-600') }}">
                                    {{ $job->last_run_status }}
                                    @if($job->last_duration_ms)
                                        · {{ $job->last_duration_ms }}ms
                                    @endif
                                </p>
                                @if($job->last_run_message)
                                <p class="mt-1 max-w-xs truncate text-slate-500" title="{{ $job->last_run_message }}">{{ $job->last_run_message }}</p>
                                @endif
                            @else
                                <span class="text-slate-400">Never</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="flex flex-col items-end gap-1.5">
                                @if($job->is_enabled)
                                    <button
                                        type="button"
                                        wire:click="disableJob('{{ $job->key }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="disableJob('{{ $job->key }}')"
                                        class="rounded-lg border border-amber-300 px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-300 dark:hover:bg-amber-950/40"
                                    >
                                        <span wire:loading.remove wire:target="disableJob('{{ $job->key }}')">Disable</span>
                                        <span wire:loading wire:target="disableJob('{{ $job->key }}')">…</span>
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="enableJob('{{ $job->key }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="enableJob('{{ $job->key }}')"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60"
                                    >
                                        <span wire:loading.remove wire:target="enableJob('{{ $job->key }}')">Enable</span>
                                        <span wire:loading wire:target="enableJob('{{ $job->key }}')">Enabling…</span>
                                    </button>
                                @endif
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if($profileKey)
                                    <button type="button" wire:click="editMessages('{{ $profileKey }}')" class="text-xs font-medium text-violet-600 hover:underline">Edit messages</button>
                                    <span class="text-slate-300">|</span>
                                    @endif
                                    <button type="button" wire:click="runNow('{{ $job->key }}')" wire:loading.attr="disabled" wire:target="runNow('{{ $job->key }}')" class="text-xs font-medium text-indigo-600 hover:underline disabled:opacity-50">
                                        <span wire:loading.remove wire:target="runNow('{{ $job->key }}')">Run now</span>
                                        <span wire:loading wire:target="runNow('{{ $job->key }}')">Running…</span>
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No jobs registered. Click “Sync registry”.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mb-8 rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <h3 class="font-semibold">Message templates</h3>
            <p class="text-xs text-slate-500">Edit email subjects, in-app notification text, and SMS copy used by automated jobs. Use placeholders shown under each field.</p>
        </div>
        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            @foreach($messageProfiles as $profileKey => $profile)
            <div class="px-4 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-medium">{{ $profile['label'] }}</p>
                        <p class="text-xs text-slate-500">Applies to: {{ implode(', ', array_map(fn ($k) => str_replace('_', ' ', $k), $profile['job_keys'] ?? [])) }}</p>
                    </div>
                    @if($editingProfile !== $profileKey)
                    <button type="button" wire:click="editMessages('{{ $profileKey }}')" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        Edit templates
                    </button>
                    @endif
                </div>

                @if($editingProfile === $profileKey)
                <form wire:submit="saveMessages" class="mt-4 space-y-4 rounded-xl border border-indigo-200 bg-indigo-50/30 p-4 dark:border-indigo-900 dark:bg-indigo-950/20">
                    @foreach($profileFields as $field)
                    <div>
                        <label class="text-sm font-medium">{{ $field['label'] }}</label>
                        @if(($field['type'] ?? 'text') === 'textarea')
                        <textarea
                            wire:model="messageForm.{{ $field['key'] }}"
                            rows="3"
                            class="mt-1 w-full rounded-lg border-slate-300 font-mono text-sm dark:border-slate-600 dark:bg-slate-800"
                            placeholder="{{ $field['placeholder'] ?? '' }}"
                        ></textarea>
                        @else
                        <input
                            wire:model="messageForm.{{ $field['key'] }}"
                            type="text"
                            class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"
                            placeholder="{{ $field['placeholder'] ?? '' }}"
                        >
                        @endif
                        @if(!empty($field['hint']))
                        <p class="mt-1 text-xs text-slate-500">{{ $field['hint'] }}</p>
                        @endif
                        @error('messageForm.'.$field['key']) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    @endforeach
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveMessages" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveMessages">Save templates</span>
                            <span wire:loading wire:target="saveMessages">Saving…</span>
                        </button>
                        <button type="button" wire:click="resetMessages('{{ $profileKey }}')" wire:confirm="Reset all fields in this group to factory defaults?" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">
                            Reset to defaults
                        </button>
                        <button type="button" wire:click="cancelMessageEdit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">
                            Cancel
                        </button>
                    </div>
                </form>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <h3 class="font-semibold">Recent activity</h3>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($recentActivity as $run)
            <div class="flex flex-wrap items-start justify-between gap-2 px-4 py-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium">
                        {{ $run->job?->name ?? 'Unknown job' }}
                        @if($run->manual)
                        <span class="ml-1 rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-indigo-700 dark:bg-indigo-900 dark:text-indigo-200">Manual</span>
                        @endif
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $run->message ?? '—' }}</p>
                    @if($run->stats)
                    <p class="mt-1 text-[10px] text-slate-400">{{ json_encode($run->stats) }}</p>
                    @endif
                </div>
                <div class="text-right text-xs whitespace-nowrap">
                    <span class="capitalize {{ $run->status === 'success' ? 'text-emerald-600' : ($run->status === 'failed' ? 'text-rose-600' : 'text-amber-600') }}">{{ $run->status }}</span>
                    @if($run->duration_ms)
                    <span class="text-slate-400"> · {{ $run->duration_ms }}ms</span>
                    @endif
                    <p class="text-slate-400">{{ $run->created_at?->format('M d, H:i') }}</p>
                </div>
            </div>
            @empty
            <p class="px-4 py-8 text-center text-sm text-slate-500">No job runs recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
