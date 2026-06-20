<div class="rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
    @if($submitted)
        <div class="p-10 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="mt-4 text-2xl font-bold">Application Submitted</h2>
            <p class="mt-2 text-slate-500">Your application number is:</p>
            <p class="mt-2 font-mono text-xl font-bold text-indigo-600">{{ $application_number }}</p>
            <p class="mt-4 text-sm text-slate-500">A confirmation email has been sent. Save your application number to track status.</p>
            <a href="{{ route('public.admission.track', $school) }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Track Application</a>
        </div>
    @else
        <div class="border-b border-slate-200 px-8 py-6 dark:border-slate-700">
            <h2 class="text-2xl font-bold">Online Admission — {{ $school->name }}</h2>
            @if($settings->portal_intro)
                <p class="mt-2 text-sm text-slate-500">{{ $settings->portal_intro }}</p>
            @endif
            @if($settings->application_deadline)
                <p class="mt-2 text-xs font-medium text-amber-600">Application deadline: {{ $settings->application_deadline->format('M d, Y H:i') }}</p>
            @endif
        </div>

        {{-- Progress --}}
        <div class="px-8 pt-6">
            <div class="flex items-center justify-between">
                @foreach($stepLabels as $i => $label)
                    @php $n = $i + 1; @endphp
                    <div class="flex flex-1 flex-col items-center">
                        <div class="flex w-full items-center">
                            @if($i > 0)
                                <div class="h-0.5 flex-1 {{ $step > $i ? 'bg-indigo-600' : 'bg-slate-200 dark:bg-slate-700' }}"></div>
                            @endif
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $step >= $n ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500 dark:bg-slate-700' }}">
                                {{ $n }}
                            </div>
                            @if($i < count($stepLabels) - 1)
                                <div class="h-0.5 flex-1 {{ $step > $n ? 'bg-indigo-600' : 'bg-slate-200 dark:bg-slate-700' }}"></div>
                            @endif
                        </div>
                        <span class="mt-1 hidden text-xs font-medium sm:block {{ $step === $n ? 'text-indigo-600' : 'text-slate-400' }}">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="p-8">
            @error('form') <p class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-300">{{ $message }}</p> @enderror

            @if($step === 1)
                <h3 class="text-lg font-semibold">Select admission class</h3>
                @if($classes->isEmpty())
                    <p class="mt-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">No classes are currently open for applications. Please check back later.</p>
                @else
                    <div class="mt-4 grid gap-3">
                        @foreach($classes as $class)
                            <label class="flex cursor-pointer items-center gap-4 rounded-xl border p-4 transition {{ $class_id == $class->id ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950' : 'border-slate-200 hover:border-indigo-300 dark:border-slate-700' }}">
                                <input type="radio" wire:model="class_id" value="{{ $class->id }}" class="text-indigo-600">
                                <span class="font-medium">{{ $class->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('class_id')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                @endif
            @endif

            @if($step === 2)
                <h3 class="text-lg font-semibold">Applicant information</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="text-sm font-medium">First name *</label><input wire:model="first_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('first_name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                    <div><label class="text-sm font-medium">Other / middle name</label><input wire:model="other_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Last name *</label><input wire:model="last_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('last_name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium">Email *</label><input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('email')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                    <div><label class="text-sm font-medium">Phone</label><input wire:model="phone" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Date of birth</label><input wire:model="date_of_birth" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Gender</label><select wire:model="gender" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium">Address</label><textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
                </div>
            @endif

            @if($step === 3)
                <h3 class="text-lg font-semibold">Parent / guardian & background</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="text-sm font-medium">Parent / guardian name</label><input wire:model="parent_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-sm font-medium">Parent phone</label><input wire:model="parent_phone" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium">Parent email</label><input wire:model="parent_email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium">Previous school</label><input wire:model="previous_school" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium">Additional notes</label><textarea wire:model="notes" rows="3" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
                </div>
            @endif

            @if($step === 4)
                <h3 class="text-lg font-semibold">Upload documents</h3>
                @if($settings->instructions)
                    <p class="mt-2 text-sm text-slate-500">{{ $settings->instructions }}</p>
                @endif
                <div class="mt-4 grid gap-4">
                    <div class="rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-600">
                        <label class="text-sm font-medium">Birth certificate (PDF or image, max 5MB)</label>
                        <input type="file" wire:model="birth_certificate" class="mt-2 block w-full text-sm" accept=".pdf,.jpg,.jpeg,.png">
                        <div wire:loading wire:target="birth_certificate" class="text-xs text-slate-500">Uploading…</div>
                        @error('birth_certificate')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-600">
                        <label class="text-sm font-medium">Report card (PDF or image, max 5MB)</label>
                        <input type="file" wire:model="report_card" class="mt-2 block w-full text-sm" accept=".pdf,.jpg,.jpeg,.png">
                        @error('report_card')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-600">
                        <label class="text-sm font-medium">Passport photo (max 2MB)</label>
                        <input type="file" wire:model="passport_photo" class="mt-2 block w-full text-sm" accept="image/*">
                        @error('passport_photo')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            @if($step === 5)
                <h3 class="text-lg font-semibold">Review & submit</h3>
                <dl class="mt-4 divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700">
                    <div class="grid grid-cols-2 gap-2 px-4 py-3 text-sm"><dt class="text-slate-500">Class</dt><dd class="font-medium">{{ $classes->firstWhere('id', $class_id)?->name ?? '—' }}</dd></div>
                    <div class="grid grid-cols-2 gap-2 px-4 py-3 text-sm"><dt class="text-slate-500">Name</dt><dd class="font-medium">{{ trim("$first_name $other_name $last_name") }}</dd></div>
                    <div class="grid grid-cols-2 gap-2 px-4 py-3 text-sm"><dt class="text-slate-500">Email</dt><dd>{{ $email }}</dd></div>
                    <div class="grid grid-cols-2 gap-2 px-4 py-3 text-sm"><dt class="text-slate-500">Phone</dt><dd>{{ $phone ?: '—' }}</dd></div>
                    <div class="grid grid-cols-2 gap-2 px-4 py-3 text-sm"><dt class="text-slate-500">Documents</dt><dd>{{ collect([$birth_certificate, $report_card, $passport_photo])->filter()->count() }} attached</dd></div>
                </dl>
                <p class="mt-4 text-xs text-slate-500">By submitting, you confirm the information provided is accurate.</p>
            @endif

            <div class="mt-8 flex justify-between gap-4">
                @if($step > 1)
                    <button type="button" wire:click="previousStep" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Back</button>
                @else
                    <a href="{{ route('public.admission.track', $school) }}" class="text-sm text-indigo-600 hover:underline self-center">Track existing application</a>
                @endif
                <div class="ml-auto">
                    @if($step < 5)
                        <button type="button" wire:click="nextStep" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700" @if($step === 1 && $classes->isEmpty()) disabled @endif>Continue</button>
                    @else
                        <button type="button" wire:click="submit" wire:loading.attr="disabled" class="rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                            <span wire:loading.remove wire:target="submit">Submit application</span>
                            <span wire:loading wire:target="submit">Submitting…</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
