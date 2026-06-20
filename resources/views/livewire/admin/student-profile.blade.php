<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-4">
            @if($student->passportUrl())
                <img src="{{ $student->passportUrl() }}" class="h-20 w-20 rounded-xl object-cover">
            @else
                <div class="flex h-20 w-20 items-center justify-center rounded-xl bg-indigo-600 text-2xl font-bold text-white">{{ $student->initials() }}</div>
            @endif
            <div>
                <a href="{{ route($routePrefix.'.students.index') }}" class="text-sm text-indigo-600 hover:underline">← Students</a>
                <h2 class="text-2xl font-bold">{{ $student->fullName() }}</h2>
                <p class="font-mono text-sm text-slate-500">{{ $student->admission_number ?? 'Pending admission number' }}</p>
                @php
                    $badgeClass = match($student->status) {
                        App\Enums\StudentStatus::Active => 'bg-emerald-100 text-emerald-800',
                        App\Enums\StudentStatus::PendingApproval => 'bg-amber-100 text-amber-800',
                        App\Enums\StudentStatus::Suspended => 'bg-rose-100 text-rose-800',
                        App\Enums\StudentStatus::Transferred => 'bg-blue-100 text-blue-800',
                        App\Enums\StudentStatus::Graduated => 'bg-indigo-100 text-indigo-800',
                        App\Enums\StudentStatus::Archived => 'bg-slate-100 text-slate-800',
                    };
                @endphp
                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">{{ $student->status->label() }}</span>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $student)
                @if($routePrefix === 'admin')
                    <a href="{{ route('admin.students.edit', $student) }}" class="rounded-lg border px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-800">Edit</a>
                @endif
            @endcan
            @if($student->admission_number && $routePrefix === 'admin')
                <a href="{{ route('admin.students.id-card', $student) }}" target="_blank" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Print ID Card</a>
            @endif
            @if($student->status === App\Enums\StudentStatus::PendingApproval)
                @can('update', $student)
                    <button wire:click="approveRegistration" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Approve Registration</button>
                @endcan
            @endif
            @if($student->status === App\Enums\StudentStatus::Archived)
                @can('update', $student)
                    <button wire:click="restoreFromArchive" wire:confirm="Restore this student and mark as active?"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Make active</button>
                @endcan
            @endif
            @if($student->status === App\Enums\StudentStatus::Graduated)
                @can('update', $student)
                    <button wire:click="restoreFromGraduation" wire:confirm="Undo graduation and mark this student as active again?"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Make active</button>
                @endcan
            @endif
        </div>
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-800">
        @foreach(['overview' => 'Overview', 'medical' => 'Medical', 'emergency' => 'Emergency', 'parents' => 'Parents', 'documents' => 'Documents', 'academic' => 'Academic', 'actions' => 'Actions'] as $tab => $label)
            <button wire:click="$set('activeTab', '{{ $tab }}')" class="rounded-lg px-4 py-2 text-sm font-medium {{ $activeTab === $tab ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950' : 'text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($activeTab === 'overview')
        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Personal details</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">First name</dt><dd>{{ $student->first_name }}</dd></div>
                    @if($student->other_name)
                    <div class="flex justify-between"><dt class="text-slate-500">Middle / other name</dt><dd>{{ $student->other_name }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Last name</dt><dd>{{ $student->last_name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Email</dt><dd>{{ $student->email ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Phone</dt><dd>{{ $student->phone ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">DOB</dt><dd>{{ $student->date_of_birth?->format('M d, Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Gender</dt><dd>{{ ucfirst($student->gender ?? '—') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Country</dt><dd>{{ $student->country ?? $student->nationality ?? '—' }}</dd></div>
                    @if($student->state_of_origin)
                    <div class="flex justify-between"><dt class="text-slate-500">State of origin</dt><dd>{{ $student->state_of_origin }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">LGA of origin</dt><dd>{{ $student->lga_of_origin ?? '—' }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Religion</dt><dd>{{ $student->religion ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Blood group</dt><dd>{{ $student->blood_group ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Current address</dt><dd class="text-right max-w-xs">{{ $student->current_address ?? $student->address ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Home address</dt><dd class="text-right max-w-xs">{{ $student->home_address ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Source</dt><dd>{{ ucfirst($student->registration_source) }}</dd></div>
                </dl>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Academic placement</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Class</dt><dd>{{ $student->schoolClass()?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Section</dt><dd>{{ $student->section?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Roll #</dt><dd>{{ $student->roll_number ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Admission date</dt><dd>{{ $student->admission_date?->format('M d, Y') ?? '—' }}</dd></div>
                </dl>
            </div>
        </div>
    @endif

    @if($activeTab === 'medical')
        <form wire:submit="saveMedical" class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="space-y-4">
                <div><label class="text-sm font-medium">Blood group</label><input wire:model="blood_group" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                <div><label class="text-sm font-medium">Allergies</label><textarea wire:model="allergies" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
                <div><label class="text-sm font-medium">Medical conditions</label><textarea wire:model="medical_conditions" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
                <div><label class="text-sm font-medium">Notes</label><textarea wire:model="medical_notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            </div>
            @can('update', $student)<button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save medical info</button>@endcan
        </form>
    @endif

    @if($activeTab === 'emergency')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @forelse($student->emergencyContacts as $contact)
                <div class="border-b border-slate-100 py-3 last:border-0 dark:border-slate-800">
                    <p class="font-medium">{{ $contact->name }} @if($contact->is_primary)<span class="text-xs text-indigo-600">(Primary)</span>@endif</p>
                    <p class="text-sm text-slate-500">{{ $contact->relationship }} · {{ $contact->phone }} · {{ $contact->email }}</p>
                </div>
            @empty
                <p class="text-slate-500">No emergency contacts. <a href="{{ route('admin.students.edit', $student) }}" class="text-indigo-600 hover:underline">Add via edit form</a>.</p>
            @endforelse
        </div>
    @endif

    @if($activeTab === 'parents')
        <div class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @if($student->parent?->user)
                <h3 class="font-semibold">Linked parent</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Name</dt><dd class="font-medium text-right">{{ $student->parent->user->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="text-right">{{ $student->parent->user->email ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Phone</dt><dd class="text-right">{{ $student->parent->user->phone ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Relation</dt><dd class="text-right capitalize">{{ $student->parent->relation ?? '—' }}</dd></div>
                    @if($student->parent->occupation)
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Occupation</dt><dd class="text-right">{{ $student->parent->occupation }}</dd></div>
                    @endif
                </dl>
                @can('update', $student)<button wire:click="unlinkParent" class="mt-4 text-sm text-rose-600 hover:underline">Unlink parent</button>@endcan
            @elseif($student->admission?->parent_name || $student->admission?->parent_phone)
                <h3 class="font-semibold">Parent / guardian (from admission)</h3>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Name</dt><dd class="font-medium text-right">{{ $student->admission->parent_name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Phone</dt><dd class="text-right">{{ $student->admission->parent_phone ?? '—' }}</dd></div>
                </dl>
                <p class="mt-4 text-xs text-slate-500">No parent portal account linked yet.</p>
                @can('update', $student)
                    <form wire:submit="linkParent" class="mt-4 space-y-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <p class="text-sm font-medium">Link parent account</p>
                        <select wire:model="parent_user_id" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">Select parent user</option>
                            @foreach($parentUsers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}@if($p->phone) · {{ $p->phone }}@endif</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Link parent</button>
                    </form>
                @endcan
            @else
                @can('update', $student)
                    <form wire:submit="linkParent" class="space-y-3">
                        <p class="text-sm text-slate-500">No parent linked to this student.</p>
                        <select wire:model="parent_user_id" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">Select parent user</option>
                            @foreach($parentUsers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}@if($p->phone) · {{ $p->phone }}@endif</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Link parent</button>
                    </form>
                @else
                    <p class="text-slate-500">No parent information on file.</p>
                @endcan
            @endif
        </div>
    @endif

    @if($activeTab === 'documents')
        <div class="grid gap-6 lg:grid-cols-2">
            @can('update', $student)
            <form wire:submit="uploadDocument" class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Upload document</h3>
                <div class="mt-4 space-y-3">
                    <input wire:model="doc_title" placeholder="Title" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <select wire:model="doc_type" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                        <option value="birth_certificate">Birth certificate</option>
                        <option value="report_card">Report card</option>
                        <option value="medical">Medical</option>
                        <option value="passport">Passport</option>
                        <option value="other">Other</option>
                    </select>
                    <input type="file" wire:model="doc_file" class="block w-full text-sm">
                </div>
                <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Upload</button>
            </form>
            @endcan
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Documents</h3>
                <ul class="mt-4 space-y-2">
                    @forelse($student->documents as $doc)
                        <li class="flex items-center justify-between text-sm">
                            <a href="{{ $doc->fileUrl() }}" target="_blank" class="text-indigo-600 hover:underline">{{ $doc->title }}</a>
                            <span class="text-slate-400">{{ $doc->type }}</span>
                            @can('update', $student)<button wire:click="deleteDocument('{{ $doc->uuid }}')" class="text-rose-600">Delete</button>@endcan
                        </li>
                    @empty
                        <li class="text-slate-500">No documents uploaded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    @if($activeTab === 'academic')
        <div class="space-y-6">
            @can('promoteDemote', $student)
            <form wire:submit="promoteStudent" class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Promote / change section</h3>
                <p class="mt-1 text-sm text-slate-500">Choose a class and arm. Each class needs at least one arm (section) — a default arm is created automatically if missing.</p>
                <select wire:model="promote_section_id" class="mt-3 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select class / section</option>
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
                @if($classes->isEmpty())
                <p class="mt-3 text-sm text-amber-700">No classes found for this school. <a href="{{ route('admin.academic') }}" class="font-medium underline">Create classes</a> under Academic Management first.</p>
                @elseif($sections->isEmpty())
                <p class="mt-3 text-sm text-amber-700">No sections available. <a href="{{ route('admin.academic') }}" class="font-medium underline">Add arms / sections</a> under Academic Management.</p>
                @endif
                <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white" @disabled($sections->isEmpty())>Promote</button>
            </form>
            @endcan
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Promotion history</h3>
                @forelse($student->promotions as $promo)
                    <div class="mt-3 border-b border-slate-100 py-2 text-sm dark:border-slate-800">
                        <p>{{ $promo->promotion_type }} — {{ $promo->effective_date->format('M d, Y') }}</p>
                        <p class="text-slate-500">{{ $promo->sectionPlacementLabel($promo->fromSection) }} → {{ $promo->sectionPlacementLabel($promo->toSection) }}</p>
                    </div>
                @empty
                    <p class="mt-2 text-slate-500">No promotion records.</p>
                @endforelse
            </div>
        </div>
    @endif

    @if($activeTab === 'actions')
        @can('update', $student)
        <form wire:submit="transferStudent" class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Transfer student</h3>
            <div class="mt-4 space-y-3">
                <select wire:model="transfer_section_id" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">New section (same school)</option>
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
                @if($schools->isNotEmpty())
                <select wire:model="transfer_school_id" class="w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Or transfer to school</option>
                    @foreach($schools as $sch)<option value="{{ $sch->id }}">{{ $sch->name }}</option>@endforeach
                </select>
                @endif
                <textarea wire:model="transfer_notes" placeholder="Notes" rows="2" class="w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Record transfer</button>
        </form>
        @endcan
    @endif
</div>
