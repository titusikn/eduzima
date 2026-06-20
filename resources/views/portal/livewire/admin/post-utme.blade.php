<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6">
        <h2 class="text-2xl font-bold">Post-UTME management</h2>
        <p class="text-sm text-slate-500">Universities, faculties, departments, and past questions</p>
    </div>

    <div class="mb-6 flex gap-2 border-b border-slate-200">
        <button wire:click="$set('activeTab', 'universities')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $activeTab === 'universities' ? 'border-violet-600 text-violet-700' : 'border-transparent text-slate-500' }}">Universities</button>
        <button wire:click="$set('activeTab', 'questions')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $activeTab === 'questions' ? 'border-violet-600 text-violet-700' : 'border-transparent text-slate-500' }}">Questions</button>
    </div>

    @if($activeTab === 'universities')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Add or edit schools on the dedicated <a href="{{ route('learn.admin.post-utme-schools') }}" wire:navigate class="font-semibold text-violet-600 underline">Post-UTME schools</a> page.</p>
        <a href="{{ route('learn.admin.post-utme-schools') }}" wire:navigate class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white">Manage schools</a>
    </div>

    @if($showUniversityForm)
    <form wire:submit="saveUniversity" class="mb-6 rounded-2xl border bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingUniversityUuid ? 'Edit' : 'New' }} university</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="text-sm font-medium">Name</label><input wire:model="uni_name" type="text" class="mt-1 w-full rounded-lg border-slate-300" required></div>
            <div><label class="text-sm font-medium">Code</label><input wire:model="uni_code" type="text" placeholder="UNILAG" class="mt-1 w-full rounded-lg border-slate-300" required></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="uni_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-violet-600 px-4 py-2 text-sm text-white">Save</button>
            <button type="button" wire:click="$set('showUniversityForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border bg-white p-4">
            <h3 class="mb-3 font-semibold">Universities</h3>
            <div class="space-y-2">
                @forelse($universities as $uni)
                <div class="rounded-lg border p-3 {{ $university_id === $uni->id ? 'border-violet-400 bg-violet-50' : '' }}">
                    <button wire:click="$set('university_id', {{ $uni->id }})" class="text-left font-medium">{{ $uni->name }} <span class="text-xs text-slate-400">({{ $uni->code }})</span></button>
                    <div class="mt-2 flex gap-2 text-xs">
                        <button wire:click="editUniversity('{{ $uni->uuid }}')" class="text-violet-600">Edit</button>
                        <button wire:click="deleteUniversity('{{ $uni->uuid }}')" wire:confirm="Delete university and all related data?" class="text-rose-600">Delete</button>
                    </div>
                </div>
                @empty
                <p class="text-sm text-slate-500">No universities yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border bg-white p-4">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-semibold">Faculties</h3>
                @if($university_id)
                <button wire:click="createFaculty" class="text-xs font-medium text-violet-600">+ Add</button>
                @endif
            </div>
            @if($showFacultyForm)
            <form wire:submit="saveFaculty" class="mb-4 rounded-lg border border-violet-200 bg-violet-50 p-3">
                <input wire:model="faculty_name" type="text" placeholder="Faculty name" class="w-full rounded border-slate-300 text-sm" required>
                <div class="mt-2 flex gap-2">
                    <button type="submit" class="rounded bg-violet-600 px-3 py-1 text-xs text-white">Save</button>
                    <button type="button" wire:click="$set('showFacultyForm', false)" class="rounded border px-3 py-1 text-xs">Cancel</button>
                </div>
            </form>
            @endif
            @if(!$university_id)
            <p class="text-sm text-slate-500">Select a university.</p>
            @else
            <div class="space-y-2">
                @forelse($faculties as $fac)
                <div class="rounded-lg border p-2 {{ $faculty_id === $fac->id ? 'border-violet-400 bg-violet-50' : '' }}">
                    <button wire:click="$set('faculty_id', {{ $fac->id }})" class="text-left text-sm font-medium">{{ $fac->name }}</button>
                    <button wire:click="deleteFaculty('{{ $fac->uuid }}')" wire:confirm="Delete faculty?" class="ml-2 text-xs text-rose-600">Delete</button>
                </div>
                @empty
                <p class="text-sm text-slate-500">No faculties yet.</p>
                @endforelse
            </div>
            @endif
        </div>

        <div class="rounded-2xl border bg-white p-4">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-semibold">Departments</h3>
                @if($faculty_id)
                <button wire:click="createDepartment" class="text-xs font-medium text-violet-600">+ Add</button>
                @endif
            </div>
            @if($showDepartmentForm)
            <form wire:submit="saveDepartment" class="mb-4 rounded-lg border border-violet-200 bg-violet-50 p-3">
                <input wire:model="department_name" type="text" placeholder="Department name" class="w-full rounded border-slate-300 text-sm" required>
                <div class="mt-2 flex gap-2">
                    <button type="submit" class="rounded bg-violet-600 px-3 py-1 text-xs text-white">Save</button>
                    <button type="button" wire:click="$set('showDepartmentForm', false)" class="rounded border px-3 py-1 text-xs">Cancel</button>
                </div>
            </form>
            @endif
            @if(!$faculty_id)
            <p class="text-sm text-slate-500">Select a faculty.</p>
            @else
            <div class="space-y-2">
                @forelse($departments as $dept)
                <div class="rounded-lg border p-2 {{ $department_id === $dept->id ? 'border-violet-400 bg-violet-50' : '' }}">
                    <button wire:click="$set('department_id', {{ $dept->id }})" class="text-left text-sm font-medium">{{ $dept->name }}</button>
                    <button wire:click="deleteDepartment('{{ $dept->uuid }}')" wire:confirm="Delete department?" class="ml-2 text-xs text-rose-600">Delete</button>
                </div>
                @empty
                <p class="text-sm text-slate-500">No departments yet.</p>
                @endforelse
            </div>
            @endif
        </div>
    </div>
    @endif

    @if($activeTab === 'questions')
    <div class="mb-4 flex flex-wrap gap-3">
        <select wire:model.live="university_id" class="rounded-lg border-slate-300">
            <option value="">University</option>
            @foreach($universities as $u)
            <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="faculty_id" class="rounded-lg border-slate-300" @disabled(!$university_id)>
            <option value="">Faculty</option>
            @foreach($faculties as $f)
            <option value="{{ $f->id }}">{{ $f->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="department_id" class="rounded-lg border-slate-300" @disabled(!$faculty_id)>
            <option value="">Department</option>
            @foreach($departments as $d)
            <option value="{{ $d->id }}">{{ $d->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="year" class="rounded-lg border-slate-300">
            @foreach($years as $y)
            <option value="{{ $y }}">{{ $y }}</option>
            @endforeach
        </select>
        <select wire:model.live="subject_id" class="rounded-lg border-slate-300">
            <option value="">Subject</option>
            @foreach($subjects as $s)
            <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
        @if($subject_id && $department_id)
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search…" class="rounded-lg border-slate-300">
        @endif
    </div>

    @if($subject_id && $department_id)
    <div class="mb-4 flex gap-2">
        <button wire:click="$set('showImport', true)" class="rounded-lg border px-4 py-2 text-sm">Bulk import</button>
        <button wire:click="createQuestion" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white">Add question</button>
    </div>
    @endif

    @if($showImport && $subject_id && $department_id)
    <form wire:submit="import" class="mb-8 rounded-2xl border bg-white p-6">
        <h3 class="mb-4 font-semibold">Bulk import</h3>
        <input wire:model="importFile" type="file" accept=".json,.xlsx,.xls" class="text-sm">
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-violet-600 px-4 py-2 text-sm text-white">Import</button>
            <button type="button" wire:click="$set('showImport', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @if($showQuestionForm && $subject_id && $department_id)
    <form wire:submit="saveQuestion" class="mb-8 rounded-2xl border bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingQuestionUuid ? 'Edit' : 'New' }} question</h3>
        <div class="grid gap-4">
            <div><label class="text-sm font-medium">Question</label><textarea wire:model="body" rows="3" class="mt-1 w-full rounded-lg border-slate-300" required></textarea></div>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="text-sm font-medium">Option A</label><textarea wire:model="option_a" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option B</label><textarea wire:model="option_b" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option C</label><textarea wire:model="option_c" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option D</label><textarea wire:model="option_d" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="text-sm font-medium">Correct answer</label><select wire:model="correct_label" class="mt-1 w-full rounded-lg border-slate-300"><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select></div>
                <div><label class="text-sm font-medium">Difficulty</label><select wire:model="difficulty" class="mt-1 w-full rounded-lg border-slate-300"><option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option></select></div>
            </div>
            <div><label class="text-sm font-medium">Explanation</label><textarea wire:model="explanation" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-violet-600 px-4 py-2 text-sm text-white">Save</button>
            <button type="button" wire:click="$set('showQuestionForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @if(!$university_id || !$faculty_id || !$department_id || !$subject_id)
    <p class="py-12 text-center text-slate-500">Select university, faculty, department, year, and subject to manage questions.</p>
    @elseif($questions)
    <div class="space-y-3">
        @forelse($questions as $q)
        <div class="rounded-2xl border bg-white p-4">
            <p class="text-sm">{{ Str::limit(strip_tags($q->body), 200) }}</p>
            <p class="mt-2 text-xs text-slate-500">Correct: {{ $q->options->firstWhere('is_correct', true)?->label ?? '—' }}</p>
            <div class="mt-2">
                <button wire:click="editQuestion('{{ $q->uuid }}')" class="text-sm text-violet-600 hover:underline">Edit</button>
                <button wire:click="deleteQuestion('{{ $q->uuid }}')" wire:confirm="Delete?" class="ml-3 text-sm text-rose-600 hover:underline">Delete</button>
            </div>
        </div>
        @empty
        <p class="py-8 text-center text-slate-500">No questions for this selection yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $questions->links() }}</div>
    @endif
    @endif
</div>
