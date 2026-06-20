<div class="mx-auto max-w-md py-12 px-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @if(!$session)
        <h1 class="text-xl font-bold text-rose-600">Invalid QR code</h1>
        <p class="mt-2 text-sm text-slate-500">This check-in link is not recognized.</p>
        @elseif(!$valid)
        <h1 class="text-xl font-bold">Session expired</h1>
        <p class="mt-2 text-sm text-slate-500">Ask your teacher to generate a new QR code.</p>
        @else
        <h1 class="text-xl font-bold">Student check-in</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $session->school->name ?? 'School' }}</p>
        <p class="mt-2 font-medium">{{ $session->section->schoolClass?->name }} — {{ $session->section->name }}</p>
        <p class="text-sm text-slate-500">{{ $session->date->format('l, M j, Y') }}</p>

        @if($successMessage)
        <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ $successMessage }}</div>
        @endif
        @if($errorMessage)
        <div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-200">{{ $errorMessage }}</div>
        @endif

        <form wire:submit="checkIn" class="mt-6 space-y-4">
            <div>
                <label class="text-sm font-medium">Admission number</label>
                <input wire:model="admission_number" type="text" required autocomplete="off" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="e.g. STU-2024-001">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Check in</button>
        </form>
        @endif
    </div>
</div>
