<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ \App\Support\ResultRoutes::route('index') }}" class="text-sm text-indigo-600 hover:underline">← Results</a>
            <h2 class="mt-1 text-xl font-bold">{{ $batch->title }}</h2>
            <p class="text-sm text-slate-500">{{ $batch->section?->schoolClass?->name }} — {{ $batch->section?->name }} · CA {{ $batch->ca_max }} + Exam {{ $batch->exam_max }}</p>
        </div>
        @if($editable)
        <div class="flex flex-wrap items-center gap-2">
            <span wire:loading wire:target="autoSave,save" class="text-xs text-slate-500">Saving…</span>
            <span x-data x-on:scores-saved.window="$el.textContent='Saved'; setTimeout(() => $el.textContent='', 2000)" class="text-xs text-emerald-600"></span>
            <button wire:click="save" wire:loading.attr="disabled" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600">Save draft</button>
            <button wire:click="submit" wire:confirm="Submit to principal for approval?" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Submit for approval</button>
        </div>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="max-h-[70vh] overflow-x-auto overflow-y-auto overscroll-x-contain">
            <table class="w-max min-w-full border-collapse text-xs sm:text-sm">
                <thead class="sticky top-0 z-10 bg-slate-100 dark:bg-slate-800">
                    <tr>
                        <th class="sticky left-0 z-20 min-w-[160px] border-b border-r bg-slate-100 px-3 py-2 text-left font-semibold shadow-[4px_0_8px_-2px_rgba(0,0,0,0.08)] dark:bg-slate-800 dark:shadow-[4px_0_8px_-2px_rgba(0,0,0,0.4)]">Student</th>
                        @foreach($subjects as $subject)
                        <th colspan="2" class="min-w-[7rem] border-b border-r px-2 py-2 text-center font-semibold whitespace-nowrap">{{ $subject->name }}</th>
                        @endforeach
                    </tr>
                    <tr class="bg-slate-50 dark:bg-slate-800/80">
                        <th class="sticky left-0 z-20 min-w-[160px] border-r bg-slate-50 shadow-[4px_0_8px_-2px_rgba(0,0,0,0.08)] dark:bg-slate-800 dark:shadow-[4px_0_8px_-2px_rgba(0,0,0,0.4)]"></th>
                        @foreach($subjects as $subject)
                        <th class="min-w-[3.5rem] border-r px-1 py-1 text-center text-xs text-slate-500">CA</th>
                        <th class="min-w-[3.5rem] border-r px-1 py-1 text-center text-xs text-slate-500">Exam</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                        <td class="sticky left-0 z-10 min-w-[160px] border-r bg-white px-3 py-1 font-medium shadow-[4px_0_8px_-2px_rgba(0,0,0,0.08)] dark:bg-slate-900 dark:shadow-[4px_0_8px_-2px_rgba(0,0,0,0.4)]">{{ $student->fullName() }}</td>
                        @foreach($subjects as $subject)
                        <td class="min-w-[3.5rem] border-r p-0">
                            <input type="number" step="0.01" min="0" max="{{ $batch->ca_max }}"
                                   wire:model.blur="scores.{{ $student->uuid }}.{{ $subject->id }}.ca"
                                   wire:blur="autoSave"
                                   @disabled(!$editable)
                                   class="w-full min-w-[3.5rem] border-0 bg-transparent px-2 py-1.5 text-center focus:bg-indigo-50 focus:ring-1 focus:ring-indigo-400 dark:focus:bg-indigo-950">
                        </td>
                        <td class="min-w-[3.5rem] border-r p-0">
                            <input type="number" step="0.01" min="0" max="{{ $batch->exam_max }}"
                                   wire:model.blur="scores.{{ $student->uuid }}.{{ $subject->id }}.exam"
                                   wire:blur="autoSave"
                                   @disabled(!$editable)
                                   class="w-full min-w-[3.5rem] border-0 bg-transparent px-2 py-1.5 text-center focus:bg-indigo-50 focus:ring-1 focus:ring-indigo-400 dark:focus:bg-indigo-950">
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="mt-2 text-xs text-slate-500">Scroll horizontally for more subjects. Tab between cells; each cell auto-saves on blur and recalculates grades, GPA, and class position.</p>
</div>
