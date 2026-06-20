<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admission Letter — {{ $admission->admission_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4f46e5; padding-bottom: 15px; }
        .header h1 { color: #4f46e5; margin: 0; font-size: 22px; }
        .meta { margin: 20px 0; }
        .meta td { padding: 4px 12px 4px 0; }
        .signature { margin-top: 50px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $school->name }}</h1>
        <p>{{ $school->address ?? '' }}@if($school->city), {{ $school->city }}@endif</p>
        @if($school->phone)<p>Tel: {{ $school->phone }}</p>@endif
    </div>

    <p><strong>Date:</strong> {{ now()->format('F d, Y') }}</p>

    <p><strong>{{ $admission->fullName() }}</strong><br>
    {{ $admission->email }}<br>
    @if($admission->address){{ $admission->address }}@endif</p>

    <p><strong>Re: Letter of Admission — {{ $admission->schoolClass?->name ?? 'N/A' }}</strong></p>

    <p>Dear {{ $admission->first_name }},</p>

    <p>We are pleased to inform you that your application <strong>{{ $admission->application_number }}</strong> has been <strong>approved</strong> for admission to <strong>{{ $school->name }}</strong> for the class of <strong>{{ $admission->schoolClass?->name ?? 'the selected programme' }}</strong>.</p>

    <table class="meta">
        <tr><td><strong>Admission number:</strong></td><td>{{ $admission->admission_number }}</td></tr>
        <tr><td><strong>Application number:</strong></td><td>{{ $admission->application_number }}</td></tr>
        <tr><td><strong>Approved on:</strong></td><td>{{ $admission->reviewed_at?->format('F d, Y') ?? now()->format('F d, Y') }}</td></tr>
    </table>

    <p>Please report to the school administration office with this letter and required documents to complete your enrollment.</p>

    <p>Congratulations on your admission. We look forward to welcoming you.</p>

    <div class="signature">
        <p>Yours sincerely,</p>
        <p><strong>Admissions Office</strong><br>{{ $school->name }}</p>
    </div>
</body>
</html>
