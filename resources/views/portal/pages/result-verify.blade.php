<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Result — {{ $portalName }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 antialiased">
    <div class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center p-6">
        <div class="w-full rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-center text-sm font-medium uppercase tracking-wide text-emerald-600">{{ $portalName }}</p>
            <h1 class="mt-2 text-center text-2xl font-bold">Result verification</h1>

            @if($payload)
            <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-center text-sm font-semibold text-emerald-800">✓ Authentic result slip</div>
            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Candidate</dt><dd class="font-medium">{{ $payload['student'] }}</dd></div>
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Exam</dt><dd class="font-medium">{{ $payload['exam'] }}</dd></div>
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Subject</dt><dd>{{ $payload['subject'] ?? '—' }}</dd></div>
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Score</dt><dd class="font-bold text-emerald-700">{{ $payload['score'] }}/{{ $payload['max_score'] }} ({{ $payload['percentage'] }}%)</dd></div>
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Grade</dt><dd class="font-bold">{{ $payload['grade'] }}</dd></div>
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Status</dt><dd>{{ $payload['passed'] ? 'Pass' : 'Fail' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Reference</dt><dd class="font-mono text-xs">{{ $payload['reference'] }}</dd></div>
            </dl>
            @else
            <div class="mt-6 rounded-xl bg-rose-50 px-4 py-3 text-center text-sm text-rose-800">Invalid or incomplete result reference.</div>
            @endif

            <a href="{{ route('learn.home') }}" class="mt-8 block text-center text-sm text-emerald-600 hover:underline">← Portal home</a>
        </div>
    </div>
</body>
</html>
