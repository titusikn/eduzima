<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Result Slip</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 0; padding: 24px; }
        .header { text-align: center; border-bottom: 2px solid #059669; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 20px; color: #059669; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 11px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid td { padding: 8px 10px; border: 1px solid #e2e8f0; }
        .grid td.label { background: #f8fafc; font-weight: bold; width: 35%; }
        .summary { text-align: center; margin: 20px 0; }
        .summary .score { font-size: 28px; font-weight: bold; color: #059669; }
        .summary .grade { font-size: 22px; font-weight: bold; color: #4f46e5; }
        .qr { text-align: center; margin-top: 24px; padding-top: 16px; border-top: 1px dashed #cbd5e1; }
        .qr img { width: 120px; height: 120px; }
        .footer { margin-top: 16px; font-size: 10px; color: #64748b; text-align: center; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-weight: bold; }
        .pass { background: #d1fae5; color: #065f46; }
        .fail { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    @php $attempt = $summary['attempt']; @endphp
    <div class="header">
        <h1>{{ $portalName }}</h1>
        <p>Official CBT Result Slip</p>
    </div>

    <table class="grid">
        <tr><td class="label">Candidate</td><td>{{ $attempt->user->name }}</td></tr>
        <tr><td class="label">Email</td><td>{{ $attempt->user->email }}</td></tr>
        <tr><td class="label">Examination</td><td>{{ $attempt->pack->title }}</td></tr>
        <tr><td class="label">Category</td><td>{{ $attempt->pack->category?->name ?? '—' }}</td></tr>
        <tr><td class="label">Subject</td><td>{{ $attempt->pack->subject?->name ?? '—' }}</td></tr>
        <tr><td class="label">Reference</td><td>{{ $attempt->uuid }}</td></tr>
        <tr><td class="label">Submitted</td><td>{{ $attempt->submitted_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
    </table>

    <div class="summary">
        <div class="score">{{ $summary['score'] }} / {{ $summary['max_score'] }} ({{ $summary['percentage'] }}%)</div>
        <div class="grade">Grade: {{ $summary['grade'] }} — {{ $summary['grade_label'] }}</div>
        <p>Position: {{ $summary['position'] ?? '—' }} of {{ $summary['total_participants'] ?? '—' }}</p>
        <span class="badge {{ $summary['passed'] ? 'pass' : 'fail' }}">{{ $summary['passed'] ? 'PASS' : 'FAIL' }}</span>
    </div>

    @if(!empty($summary['analytics']['weak_areas']))
    <p><strong>Areas to improve:</strong>
        {{ collect($summary['analytics']['weak_areas'])->pluck('label')->join(', ') }}
    </p>
    @endif

    <div class="qr">
        <p><strong>Scan to verify authenticity</strong></p>
        <img src="{{ $qrDataUri }}" alt="QR verification">
        <p style="font-size: 9px; word-break: break-all;">{{ $verifyUrl }}</p>
    </div>

    <div class="footer">
        This document was generated electronically. Verify at the URL above or scan the QR code.
    </div>
</body>
</html>
