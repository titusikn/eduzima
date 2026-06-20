<div>
    <div class="mb-6">
        <a href="{{ route('admin.students.index') }}" class="text-sm text-indigo-600 hover:underline">← Back to students</a>
        <h2 class="mt-2 text-2xl font-bold">{{ $student ? 'Edit Student' : 'Add Student' }}</h2>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Basic information</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">First name *</label>
                    <input wire:model="first_name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('first_name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Middle / other name</label>
                    <input wire:model="other_name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" placeholder="Optional">
                    @error('other_name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Last name *</label>
                    <input wire:model="last_name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('last_name')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Email</label>
                    <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-sm font-medium">Phone</label>
                    <input wire:model="phone" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-sm font-medium">Portal password {{ $student ? '' : '(optional)' }}</label>
                    <input wire:model="account_password" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" placeholder="{{ $student ? 'Leave blank to keep current password' : 'Leave blank to use email as default' }}">
                    <p class="mt-0.5 text-xs text-slate-400">Admin can set or change student login password here.</p>
                    @error('account_password')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Date of birth</label>
                    <input wire:model="date_of_birth" type="text" placeholder="dd/mm/yyyy" maxlength="10"
                           class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <p class="mt-0.5 text-xs text-slate-400">Format: dd/mm/yyyy (e.g. 09/04/1995)</p>
                    @error('date_of_birth')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Gender</label>
                    <select wire:model="gender" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">—</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium">Section / class</label>
                    <select wire:model="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">Unassigned</option>
                        @foreach($classes as $class)
                            @if($class->sections->isNotEmpty())
                            <optgroup label="{{ $class->name }}">
                                @foreach($class->sections as $section)
                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                                @endforeach
                            </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium">Roll number</label>
                    <input wire:model="roll_number" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-sm font-medium">Admission date</label>
                    <input wire:model="admission_date" type="text" placeholder="dd/mm/yyyy" maxlength="10"
                           class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <p class="mt-0.5 text-xs text-slate-400">Format: dd/mm/yyyy</p>
                    @error('admission_date')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Blood group</label>
                    <select wire:model="blood_group" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">—</option>
                        @foreach($bloodGroups as $group)
                            <option value="{{ $group }}">{{ $group }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium">Religion</label>
                    <select wire:model="religion" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">—</option>
                        @foreach($religions as $r)
                            <option value="{{ $r }}">{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Previous school</label>
                    <input wire:model="previous_school" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Origin & country</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">Country *</label>
                    <select wire:model.live="country" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        @foreach($countries as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                    @error('country')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($isNigeria)
                    <div>
                        <label class="text-sm font-medium">State of origin *</label>
                        <select wire:model.live="state_of_origin" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            <option value="">Select state</option>
                            @foreach($nigerianStates as $state)
                                <option value="{{ $state }}">{{ $state }}</option>
                            @endforeach
                        </select>
                        @error('state_of_origin')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">LGA of origin *</label>
                        <select wire:model="lga_of_origin" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" @disabled(! $state_of_origin)>
                            <option value="">Select LGA</option>
                            @foreach($nigerianLgas as $lga)
                                <option value="{{ $lga }}">{{ $lga }}</option>
                            @endforeach
                        </select>
                        @error('lga_of_origin')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Addresses</h3>
            <div class="mt-4 grid gap-4">
                <div>
                    <label class="text-sm font-medium">Current address</label>
                    <textarea wire:model="current_address" rows="2" placeholder="Where the student currently lives"
                              class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea>
                </div>
                <div>
                    <label class="text-sm font-medium">Home address</label>
                    <textarea wire:model="home_address" rows="2" placeholder="Permanent / family home address"
                              class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"></textarea>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Passport photo</h3>
            <div class="mt-4">
                <input type="file" wire:model="passportUpload" accept="image/jpeg,image/png,image/jpg,image/webp" class="block text-sm text-slate-500">
                <p class="mt-1 text-xs text-slate-400">JPG, PNG or WebP — maximum 2MB</p>
                <div wire:loading wire:target="passportUpload" class="mt-2 text-sm text-slate-500">Checking photo…</div>
                <div wire:loading.remove wire:target="passportUpload">
                    @error('passportUpload')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @if($passportUploadSuccess)
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-emerald-600">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            {{ $passportUploadSuccess }}
                        </p>
                    @endif
                </div>
                @if($passportPhotoValid && $passportUpload)
                    <img src="{{ $passportUpload->temporaryUrl() }}" alt="Preview" class="mt-3 h-24 w-24 rounded-lg border object-cover dark:border-slate-700">
                @elseif($student?->passportUrl())
                    <img src="{{ $student->passportUrl() }}" alt="Current photo" class="mt-3 h-24 w-24 rounded-lg border object-cover dark:border-slate-700">
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold">Emergency contacts</h3>
                <button type="button" wire:click="addEmergencyContact" class="text-sm text-indigo-600 hover:underline">+ Add contact</button>
            </div>
            @foreach($emergency_contacts as $i => $contact)
                <div class="mt-4 grid gap-3 rounded-lg border border-slate-100 p-4 dark:border-slate-800 sm:grid-cols-2">
                    <div><label class="text-xs font-medium">Name</label><input wire:model="emergency_contacts.{{ $i }}.name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-xs font-medium">Phone</label><input wire:model="emergency_contacts.{{ $i }}.phone" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-xs font-medium">Relationship</label><input wire:model="emergency_contacts.{{ $i }}.relationship" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    <div><label class="text-xs font-medium">Email</label><input wire:model="emergency_contacts.{{ $i }}.email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                    @if(count($emergency_contacts) > 1)
                        <div class="sm:col-span-2"><button type="button" wire:click="removeEmergencyContact({{ $i }})" class="text-sm text-rose-600">Remove</button></div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Parent linking</h3>
            <select wire:model="parent_user_id" class="mt-2 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">No parent linked</option>
                @foreach($parentUsers as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }} ({{ $parent->email }})</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save student</button>
    </form>
</div>
