<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Timetable — {{ $section->schoolClass?->name }} {{ $section->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 4px; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; text-transform: capitalize; }
        .period { background: #f8fafc; font-weight: bold; width: 40px; }
        .subject { font-weight: bold; color: #4338ca; }
        .sub { font-size: 8px; color: #64748b; }
    </style>
</head>
<body>
    <h1>{{ $school->name }}</h1>
    <p class="meta">Class timetable: {{ $section->schoolClass?->name }} — {{ $section->name }} · Generated {{ $generatedAt->format('M j, Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Period</th>
                @foreach($grid['days'] as $day)
                <th>{{ $day }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($grid['periods'] as $period)
            <tr>
                <td class="period">P{{ $period }}</td>
                @foreach($grid['days'] as $day)
                @php $cell = $grid['grid'][$day][$period] ?? null; @endphp
                <td>
                    @if($cell)
                    <div class="subject">{{ $cell->subject?->name }}</div>
                    <div class="sub">{{ $cell->teacher?->user?->name }}</div>
                    <div class="sub">{{ $cell->classroom?->name ?? $cell->room }}</div>
                    @if($cell->start_time)<div class="sub">{{ \Carbon\Carbon::parse($cell->start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($cell->end_time)->format('H:i') }}</div>@endif
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
