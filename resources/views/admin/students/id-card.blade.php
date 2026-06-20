<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>ID Card — {{ $student->fullName() }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body class="bg-slate-100 p-8">
    <div class="no-print mb-6 flex gap-3">
        <button onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Print ID Card</button>
        <button onclick="window.close()" class="rounded-lg border px-4 py-2 text-sm">Close</button>
    </div>

    <div class="mx-auto w-[340px] overflow-hidden rounded-2xl border-2 border-indigo-600 bg-white shadow-xl">
        <div class="bg-indigo-600 px-4 py-3 text-center text-white">
            <p class="text-xs uppercase tracking-wider opacity-90">Student ID Card</p>
            <p class="text-lg font-bold">{{ $student->school?->name ?? config('app.name') }}</p>
        </div>
        <div class="p-4 text-center">
            @if($student->passportUrl())
                <img src="{{ $student->passportUrl() }}" class="mx-auto h-28 w-28 rounded-xl border object-cover">
            @else
                <div class="mx-auto flex h-28 w-28 items-center justify-center rounded-xl bg-indigo-100 text-3xl font-bold text-indigo-700">{{ $student->initials() }}</div>
            @endif
            <h1 class="mt-3 text-xl font-bold text-slate-900">{{ $student->fullName() }}</h1>
            <p class="font-mono text-sm text-indigo-600">{{ $student->admission_number }}</p>
            @if($student->section)
                <p class="mt-1 text-sm text-slate-600">{{ $student->section->schoolClass?->name }} — {{ $student->section->name }}</p>
            @endif
            @if($student->roll_number)
                <p class="text-xs text-slate-500">Roll: {{ $student->roll_number }}</p>
            @endif
        </div>
        <div class="border-t bg-slate-50 px-4 py-2 text-center text-xs text-slate-500">
            Valid for academic year · {{ now()->format('Y') }}
        </div>
    </div>
</body>
</html>
