<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">Admission Settings</h2>
            <p class="text-sm text-slate-500">Quotas, deadlines, portal content, and entrance exams</p>
        </div>
        <a href="{{ route('admin.portal-settings') }}" class="text-sm text-indigo-600 hover:underline">Portal on/off toggle →</a>
    </div>

    <form wire:submit="save" class="space-y-8">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Global settings</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Application deadline (all classes)</label>
                    <input wire:model="application_deadline" type="datetime-local" class="mt-1 w-full max-w-md rounded-lg border-slate-300 dark:bg-slate-800">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Portal introduction</label>
                    <textarea wire:model="portal_intro" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Document instructions</label>
                    <textarea wire:model="instructions" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
                </div>
                <label class="flex items-center gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" wire:model="entrance_exam_enabled" class="rounded border-slate-300">
                    Enable entrance exam module
                </label>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-700">
                <h3 class="font-semibold">Per-class quotas & deadlines</h3>
                <p class="text-sm text-slate-500">Quota 0 = unlimited. Closed classes are hidden from the public portal.</p>
            </div>
            <div class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($classConfigs as $classId => $config)
                <div class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4" wire:key="class-{{ $classId }}">
                    <div class="lg:col-span-4">
                        <p class="font-semibold">{{ $config['class_name'] }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500">Quota</label>
                        <input wire:model="classConfigs.{{ $classId }}.quota" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500">Class deadline</label>
                        <input wire:model="classConfigs.{{ $classId }}.deadline" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="classConfigs.{{ $classId }}.is_open" class="rounded border-slate-300">
                            Open for applications
                        </label>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="classConfigs.{{ $classId }}.entrance_exam_required" class="rounded border-slate-300">
                            Exam required
                        </label>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500">Exam date</label>
                        <input wire:model="classConfigs.{{ $classId }}.entrance_exam_at" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-slate-500">Exam location</label>
                        <input wire:model="classConfigs.{{ $classId }}.entrance_exam_location" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 font-semibold text-white hover:bg-indigo-700">Save settings</button>
    </form>
</div>
