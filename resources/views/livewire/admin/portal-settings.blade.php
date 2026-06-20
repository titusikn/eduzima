<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Portal Settings</h2>
        <p class="text-sm text-slate-500">Control public admission and student registration access</p>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold">Enable Admission Portal</h3>
                    <p class="mt-1 text-sm text-slate-500">When enabled, the public admission application routes are accessible. When disabled, applicants cannot access the portal.</p>
                </div>
                <button wire:click="toggleAdmission"
                        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full transition {{ $admissionEnabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                    <span class="inline-block h-5 w-5 translate-x-1 transform rounded-full bg-white shadow transition {{ $admissionEnabled ? 'translate-x-6' : '' }}"></span>
                </button>
            </div>
            <p class="mt-4 text-sm font-medium {{ $admissionEnabled ? 'text-emerald-600' : 'text-rose-600' }}">
                Status: {{ $admissionEnabled ? 'OPEN — Admission portal is public' : 'CLOSED — Admission portal is blocked' }}
            </p>
            @if($admissionEnabled && auth()->user()->school)
            <a href="{{ route('public.admission', auth()->user()->school) }}" target="_blank" class="mt-3 inline-block text-sm text-indigo-600 hover:underline">View admission portal →</a>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold">Enable Student Registration</h3>
                    <p class="mt-1 text-sm text-slate-500">When enabled, the public registration form is accessible. When disabled, the route is blocked.</p>
                </div>
                <button wire:click="toggleRegistration"
                        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full transition {{ $registrationEnabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}">
                    <span class="inline-block h-5 w-5 translate-x-1 transform rounded-full bg-white shadow transition {{ $registrationEnabled ? 'translate-x-6' : '' }}"></span>
                </button>
            </div>
            <p class="mt-4 text-sm font-medium {{ $registrationEnabled ? 'text-emerald-600' : 'text-rose-600' }}">
                Status: {{ $registrationEnabled ? 'OPEN — Public form is accessible' : 'CLOSED — Public form is blocked' }}
            </p>
            @if($registrationEnabled && auth()->user()->school)
            <a href="{{ route('public.registration', auth()->user()->school) }}" target="_blank" class="mt-3 inline-block text-sm text-indigo-600 hover:underline">View public form →</a>
            @endif
        </div>
    </div>
</div>
