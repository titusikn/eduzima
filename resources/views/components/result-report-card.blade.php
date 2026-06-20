@props(['report'])

@if($report)
<div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b pb-4">
        <div>
            <h3 class="text-lg font-bold">{{ $report['student']->fullName() }}</h3>
            <p class="text-sm text-slate-500">{{ $report['batch']->title }} · {{ $report['batch']->section?->schoolClass?->name }} {{ $report['batch']->section?->name }}</p>
        </div>
        <div class="text-right text-sm">
            <p>Position: <strong>{{ $report['summary']->position }}</strong></p>
            <p>Average: <strong>{{ $report['summary']->average }}%</strong> · GPA: <strong>{{ $report['summary']->gpa }}</strong></p>
            <p>Grade: <strong class="text-indigo-600">{{ $report['summary']->overall_grade }}</strong></p>
        </div>
    </div>
    <table class="mt-4 w-full text-sm">
        <thead><tr class="border-b text-left text-xs uppercase text-slate-500"><th class="py-2">Subject</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th></tr></thead>
        <tbody>
            @foreach($report['scores'] as $score)
            <tr class="border-b border-slate-100 dark:border-slate-800">
                <td class="py-2">{{ $score->subject?->name }}</td>
                <td>{{ $score->ca_score ?? '—' }}</td>
                <td>{{ $score->exam_score ?? '—' }}</td>
                <td class="font-medium">{{ $score->total_score }}</td>
                <td>{{ $score->grade }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @if($report['summary']->teacher_comment || $report['summary']->principal_comment)
    <div class="mt-4 space-y-2 text-sm">
        @if($report['summary']->teacher_comment)<p><strong>Teacher:</strong> {{ $report['summary']->teacher_comment }}</p>@endif
        @if($report['summary']->principal_comment)<p><strong>Principal:</strong> {{ $report['summary']->principal_comment }}</p>@endif
    </div>
    @endif
</div>
@endif
