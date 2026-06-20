<div>
    <div class="mb-6">
        <a href="{{ route('admin.admissions') }}" class="text-sm text-indigo-600 hover:underline">← Back to admissions</a>
        <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold">{{ $admission->fullName() }}</h2>
                <p class="font-mono text-sm text-slate-500">{{ $admission->application_number }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-sm font-medium bg-{{ $admission->status->color() }}-100 text-{{ $admission->status->color() }}-800">
                {{ $admission->status->label() }}
            </span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Applicant details</h3>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Class</dt><dd class="font-medium">{{ $admission->schoolClass?->name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd>{{ $admission->email }}</dd></div>
                    <div><dt class="text-slate-500">Phone</dt><dd>{{ $admission->phone ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">DOB</dt><dd>{{ $admission->date_of_birth?->format('M d, Y') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Gender</dt><dd>{{ ucfirst($admission->gender ?? '—') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd>{{ $admission->address ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Parent</dt><dd>{{ $admission->parent_name ?? '—' }} ({{ $admission->parent_phone ?? '—' }})</dd></div>
                    <div><dt class="text-slate-500">Previous school</dt><dd>{{ $admission->previous_school ?? '—' }}</dd></div>
                    @if($admission->notes)<div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd>{{ $admission->notes }}</dd></div>@endif
                </dl>
            </div>

            @if($admission->documents->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Documents</h3>
                <ul class="mt-4 space-y-2">
                    @foreach($admission->documents as $doc)
                    <li class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm dark:border-slate-800">
                        <span>{{ $doc->title }} <span class="text-slate-400">({{ $doc->type }})</span></span>
                        <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" class="text-indigo-600 hover:underline">View</a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Internal comments</h3>
                <div class="mt-4 space-y-3 max-h-64 overflow-y-auto">
                    @forelse($admission->comments as $c)
                    <div class="rounded-lg bg-slate-50 p-3 text-sm dark:bg-slate-800">
                        <p class="text-slate-600 dark:text-slate-300">{{ $c->body }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $c->author?->name ?? 'System' }} · {{ $c->created_at->diffForHumans() }}</p>
                    </div>
                    @empty
                    <p class="text-sm text-slate-500">No comments yet.</p>
                    @endforelse
                </div>
                <form wire:submit="addComment" class="mt-4">
                    <textarea wire:model="comment" rows="2" class="w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Add internal note…"></textarea>
                    <button type="submit" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">Add comment</button>
                </form>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Workflow</h3>
                <form wire:submit="updateStatus" class="mt-4 space-y-4">
                    <div>
                        <label class="text-sm font-medium">Status</label>
                        <select wire:model="newStatus" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($newStatus === 'approved')
                    <div>
                        <label class="text-sm font-medium">Enroll into section</label>
                        <select wire:model="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">Auto-select first section</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @if($newStatus === 'rejected')
                    <div>
                        <label class="text-sm font-medium">Rejection reason</label>
                        <textarea wire:model="rejection_reason" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
                    </div>
                    @endif
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="notify_applicant" class="rounded border-slate-300">
                        Email applicant
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Update status</button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Entrance exam</h3>
                <form wire:submit="saveExam" class="mt-4 space-y-3">
                    <div>
                        <label class="text-sm font-medium">Score (0–100)</label>
                        <input wire:model="exam_score" type="number" step="0.01" min="0" max="100" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-sm font-medium">Scheduled at</label>
                        <input wire:model="exam_scheduled_at" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <button type="submit" class="w-full rounded-lg border border-slate-300 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600">Save exam</button>
                </form>
            </div>

            @if($admission->status === App\Enums\AdmissionStatus::Approved)
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 dark:border-emerald-900 dark:bg-emerald-950">
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-200">Admission number</p>
                <p class="font-mono text-lg font-bold text-emerald-900 dark:text-emerald-100">{{ $admission->admission_number }}</p>
                <a href="{{ route('admin.admissions.letter', $admission) }}" target="_blank" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">Download offer letter (PDF)</a>
                @if($admission->student)
                <a href="{{ route('admin.students.show', $admission->student) }}" class="mt-2 block text-sm text-indigo-600 hover:underline">View enrolled student →</a>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
