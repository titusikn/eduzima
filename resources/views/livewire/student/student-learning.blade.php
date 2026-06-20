<div>
    <h2 class="text-2xl font-bold">E-Learning</h2>
    <p class="text-sm text-slate-500">Exams, study materials & assignments</p>

    @if($studentProfile?->section)
    <p class="mt-2 text-sm text-indigo-700 dark:text-indigo-300">
        Your class arm: <strong>{{ $studentProfile->section->schoolClass?->name }} — {{ $studentProfile->section->name }}</strong>
        (only exams for this arm appear here)
    </p>
    @endif

    @if(session('status'))
    <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-2 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
    @endif

    <div class="mt-8">
        <h3 class="text-lg font-semibold">Online exams</h3>
        <p class="mt-1 text-sm text-slate-500">Open an exam below to start. You can also use the sidebar link <strong>E-Learning</strong> anytime.</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @forelse($exams as $exam)
            @php $access = $examAccess[$exam->uuid] ?? null; @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                @if($access['can_resume'] ?? false)
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200">In progress</span>
                @else
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Open now</span>
                @endif
                <h4 class="mt-2 font-medium">{{ $exam->title }}</h4>
                <p class="mt-1 text-sm text-slate-500">{{ $exam->subject?->name }} · {{ $exam->duration_minutes }} min · {{ $access['max_attempts'] ?? 1 }} attempt(s) allowed</p>
                <p class="mt-1 text-xs text-slate-400">{{ $exam->starts_at?->format('M d H:i') ?? 'Any time' }} – {{ $exam->ends_at?->format('M d H:i') ?? 'Any time' }}</p>
                @if($access['can_resume'] ?? false)
                <button wire:click="startExam('{{ $exam->uuid }}')" class="mt-4 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Resume exam</button>
                @else
                <button wire:click="startExam('{{ $exam->uuid }}')" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Start exam</button>
                @endif
            </div>
            @empty
            <div class="sm:col-span-2 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
                <p class="font-medium">No exams available right now.</p>
                @if(!empty($examSummary['reasons']))
                <p class="mt-2 text-amber-800 dark:text-amber-200">Common reasons:</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-amber-800 dark:text-amber-200">
                    @foreach($examSummary['reasons'] as $reason)
                    <li>{{ $reason }}</li>
                    @endforeach
                </ul>
                @endif
                <p class="mt-3 text-xs text-amber-700 dark:text-amber-300">Admins must publish the exam, assign it to <strong>your class arm</strong>, and keep the schedule open. Super admins should select the correct school in the top bar before creating exams.</p>
            </div>
            @endforelse
        </div>

        @if($completedExams->isNotEmpty())
        <div class="mt-6">
            <h4 class="text-sm font-semibold text-slate-700 dark:text-slate-300">Already attempted (schedule still open)</h4>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach($completedExams as $exam)
                @php $done = $completedExamAccess[$exam->uuid] ?? null; @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">
                    <p class="font-medium">{{ $exam->title }}</p>
                    <p class="mt-1 text-slate-500">
                        {{ $done['attempts_used'] ?? 0 }}/{{ $done['max_attempts'] ?? 1 }} attempt(s) used
                        @if(($done['latest_percentage'] ?? null) !== null)
                        · Score {{ number_format($done['latest_percentage'], 1) }}%
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-slate-400">No more attempts allowed for this exam.</p>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($upcomingExams->isNotEmpty())
        <div class="mt-6">
            <h4 class="text-sm font-semibold text-slate-700 dark:text-slate-300">Scheduled soon</h4>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach($upcomingExams as $exam)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">
                    <p class="font-medium">{{ $exam->title }}</p>
                    <p class="mt-1 text-slate-500">Opens {{ $exam->starts_at->format('M d, Y H:i') }}</p>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    @if($attempts->isNotEmpty())
    <div class="mt-10">
        <h3 class="text-lg font-semibold">Recent results</h3>
        <table class="mt-4 min-w-full text-sm rounded-2xl border border-slate-200 dark:border-slate-800">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-2 text-left">Exam</th><th class="px-4 py-2 text-left">Score</th><th class="px-4 py-2 text-left">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($attempts as $at)
                <tr><td class="px-4 py-2">{{ $at->exam?->title }}</td><td class="px-4 py-2">@if($at->percentage !== null){{ $at->percentage }}%@else—@endif</td><td class="px-4 py-2">{{ $at->status->label() }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="mt-10">
        <h3 class="text-lg font-semibold">Study materials & video lessons</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($materials as $mat)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <span class="text-xs text-indigo-600">{{ $mat->type->label() }}</span>
                <h4 class="mt-1 font-medium">{{ $mat->title }}</h4>
                @if($mat->url)
                <a href="{{ $mat->url }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">Open lesson</a>
                @endif
            </div>
            @empty
            <p class="text-slate-500">No materials published yet.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-10">
        <h3 class="text-lg font-semibold">Assignments</h3>
        <div class="mt-4 space-y-4">
            @forelse($assignments as $asg)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h4 class="font-medium">{{ $asg->title }}</h4>
                <p class="text-sm text-slate-500">Due {{ $asg->due_date->format('M d, Y') }}</p>
                @if($asg->submissions->first())
                <p class="mt-2 text-sm text-emerald-600">Submitted {{ $asg->submissions->first()->submitted_at->format('M d') }}@if($asg->submissions->first()->score) · Score: {{ $asg->submissions->first()->score }}@endif</p>
                @else
                <form wire:submit="submitAssignment('{{ $asg->uuid }}')" class="mt-3 space-y-2">
                    <textarea wire:model.live="submission.{{ $asg->uuid }}" rows="3" placeholder="Your answer…" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></textarea>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white">Submit</button>
                </form>
                @endif
            </div>
            @empty
            <p class="text-slate-500">No assignments.</p>
            @endforelse
        </div>
    </div>
</div>
