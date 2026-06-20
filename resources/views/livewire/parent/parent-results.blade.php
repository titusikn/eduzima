<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Results</h2>
        <p class="text-sm text-slate-500">Published report cards from your child's current and previous classes</p>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @if($performance->isNotEmpty())
    <div class="mb-6">
        <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Latest performance</h3>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach($performance as $item)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="font-medium">{{ $item['student']->fullName() }}</p>
                <p class="text-xs text-slate-500">{{ $item['batch']?->title }}</p>
                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-500">Average</p>
                        <p class="text-xl font-bold text-indigo-600">{{ $item['summary']->average !== null ? number_format($item['summary']->average, 1).'%' : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Grade</p>
                        <p class="text-xl font-bold text-violet-600">{{ $item['summary']->overall_grade ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">GPA · Position</p>
                        <p class="font-semibold">{{ $item['summary']->gpa ?? '—' }} · {{ $item['summary']->position ?? '—' }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-3 font-semibold">View full report card</h3>

        @if($children->count() > 1 && ! $selectedStudentUuid)
        <p class="text-sm text-amber-700 dark:text-amber-300">Select your child above to view their results.</p>
        @else
        <div class="grid gap-4 sm:max-w-md">
            <div>
                <label class="text-sm font-medium">Select class</label>
                <select wire:model.live="selectedSectionId" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" @disabled(! $selectedChild)>
                    <option value="">{{ $selectedChild ? 'Choose a class…' : 'Select your child first' }}</option>
                    @foreach($sections as $section)
                    <option value="{{ $section->id }}">
                        {{ $section->schoolClass?->name }} — {{ $section->name }}
                        @if($selectedChild && $selectedChild->section_id === $section->id) (current) @endif
                    </option>
                    @endforeach
                </select>
                @if($selectedChild && $sections->isEmpty())
                <p class="mt-2 text-sm text-slate-500">No class history found for this child.</p>
                @endif
            </div>

            <div>
                <label class="text-sm font-medium">Select term result</label>
                <select wire:model.live="selectedBatchUuid" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" @disabled(! $selectedSectionId)>
                    <option value="">{{ $selectedSectionId ? 'Choose a term…' : 'Select a class first' }}</option>
                    @foreach($batches as $b)
                    <option value="{{ $b->uuid }}">
                        {{ $b->title }}@if($b->academicTerm) · {{ $b->academicTerm->name }}@endif
                    </option>
                    @endforeach
                </select>
                @if($selectedSectionId && $batches->isEmpty())
                <p class="mt-2 text-sm text-slate-500">No published results for this class yet.</p>
                @endif
            </div>
        </div>

        @if($report)
        <div class="mt-6">
            <a href="{{ route('results.report.pdf', [$report['batch'], $report['student']]) }}" class="mb-4 inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Download PDF</a>
            <x-result-report-card :report="$report" />
        </div>
        @elseif($selectedBatchUuid)
        <p class="mt-4 text-sm text-slate-500">No published result found for this term.</p>
        @elseif($selectedSectionId)
        <p class="mt-4 text-sm text-slate-500">Select a term result above to view the report card.</p>
        @elseif($selectedChild)
        <p class="mt-4 text-sm text-slate-500">Choose a class to see results from your child's current or previous classes.</p>
        @endif
        @endif
    </div>
</div>
