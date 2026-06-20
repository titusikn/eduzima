<div>
    <h2 class="text-2xl font-bold">My Results</h2>
    <p class="text-sm text-slate-500">{{ $student->fullName() }} · Published results from all your classes</p>

    <div class="mt-6 grid gap-4 sm:max-w-md">
        <div>
            <label class="text-sm font-medium">Select class</label>
            <select wire:model.live="selectedSectionId" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">Choose a class…</option>
                @foreach($sections as $section)
                <option value="{{ $section->id }}">
                    {{ $section->schoolClass?->name }} — {{ $section->name }}
                    @if($student->section_id === $section->id) (current) @endif
                </option>
                @endforeach
            </select>
            @if($sections->isEmpty())
            <p class="mt-2 text-sm text-slate-500">No class history found for your account.</p>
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
        <a href="{{ route('results.report.pdf', [$report['batch'], $student]) }}" class="mb-4 inline-block rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Download PDF</a>
        <x-result-report-card :report="$report" />
    </div>
    @elseif($selectedBatchUuid)
    <p class="mt-4 text-slate-500">No result available yet.</p>
    @elseif($selectedSectionId)
    <p class="mt-4 text-sm text-slate-500">Select a term result above to view your report card.</p>
    @else
    <p class="mt-4 text-sm text-slate-500">Choose a class to see results from your current or previous classes.</p>
    @endif
</div>
