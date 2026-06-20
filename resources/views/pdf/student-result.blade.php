<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Result — {{ $student->fullName() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: center; }
        th { background: #f1f5f9; }
        .meta { margin: 12px 0; }
        .comments { margin-top: 16px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="margin:0;color:#4f46e5;">{{ $school->name }}</h1>
        <p style="margin:4px 0;">Student Report Card</p>
    </div>

    <div class="meta">
        <p><strong>Name:</strong> {{ $student->fullName() }} &nbsp; <strong>Admission #:</strong> {{ $student->admission_number }}</p>
        <p><strong>Class:</strong> {{ $batch->section?->schoolClass?->name }} {{ $batch->section?->name }} &nbsp; <strong>Term:</strong> {{ $batch->title }}</p>
        <p><strong>Position:</strong> {{ $summary->position }} &nbsp; <strong>Average:</strong> {{ $summary->average }}% &nbsp; <strong>GPA:</strong> {{ $summary->gpa }} &nbsp; <strong>Grade:</strong> {{ $summary->overall_grade }}</p>
    </div>

    <table>
        <thead>
            <tr><th>Subject</th><th>CA ({{ $batch->ca_max }})</th><th>Exam ({{ $batch->exam_max }})</th><th>Total</th><th>Grade</th></tr>
        </thead>
        <tbody>
            @foreach($scores as $score)
            <tr>
                <td style="text-align:left;">{{ $score->subject?->name }}</td>
                <td>{{ $score->ca_score ?? '—' }}</td>
                <td>{{ $score->exam_score ?? '—' }}</td>
                <td>{{ $score->total_score }}</td>
                <td>{{ $score->grade }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($summary->teacher_comment || $summary->principal_comment)
    <div class="comments">
        @if($summary->teacher_comment)<p><strong>Class teacher:</strong> {{ $summary->teacher_comment }}</p>@endif
        @if($summary->principal_comment)<p><strong>Principal:</strong> {{ $summary->principal_comment }}</p>@endif
    </div>
    @endif

    <p style="margin-top:24px;font-size:9px;color:#64748b;">Generated {{ now()->format('M d, Y') }} — {{ $school->name }}</p>
</body>
</html>
