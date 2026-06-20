<div>
    @php $activeSchool = app(\App\Services\SchoolSettingsService::class)->currentSchool(); @endphp
    @if($activeSchool)
    <p class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950/50 dark:text-indigo-100">
        Viewing content for <strong>{{ $activeSchool->name }}</strong>.
        @if(auth()->user()?->isSuperAdmin())
        Use the <strong>school switcher</strong> in the top bar if items look missing — they may belong to another school.
        @endif
    </p>
    @endif

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">CBT & E-Learning</h2>
            <p class="text-sm text-slate-500">Online exams, question banks, study materials & assignments</p>
        </div>
        @if($canManage && in_array($tab, ['banks','exams','materials','assignments']))
        <button wire:click="openCreateForm" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add new</button>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach(['overview'=>'Overview','banks'=>'Question banks','exams'=>'Online exams','materials'=>'Study materials','assignments'=>'Assignments','analytics'=>'Quiz analytics'] as $k=>$l)
        <button wire:click="$set('tab', '{{ $k }}')" type="button" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab===$k ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if($tab==='overview' && !empty($overview))
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([['Question banks',$overview['banks']],['Exams',$overview['exams']],['Materials',$overview['materials']],['Attempts',$overview['attempts']],['Assignments',$overview['assignments']]] as [$label,$val])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ $val }}</p></div>
        @endforeach
    </div>
    @endif

    @if($showForm && $canManage)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900">
        <h3 class="mb-4 font-semibold text-indigo-900 dark:text-indigo-100">
            {{ $editingUuid ? 'Edit' : 'Add new' }}
            @if($tab==='banks') question bank
            @elseif($tab==='exams') exam
            @elseif($tab==='materials') study material
            @elseif($tab==='assignments') assignment
            @endif
        </h3>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            @if($tab==='banks')
            <div><label class="text-sm font-medium">Bank name *</label><input wire:model="form_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Subject</label><select wire:model="form_subject_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">—</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="form_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model="form_active" class="rounded"> Active</label>
            @elseif($tab==='exams')
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Title *</label>
                <input wire:model.live="exam_title" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('exam_title') border-red-500 @enderror">
                @error('exam_title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Instructions</label>
                <textarea wire:model.live="exam_instructions" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <div>
                <label class="text-sm font-medium">Question bank *</label>
                <select wire:model.live="exam_bank_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('exam_bank_id') border-red-500 @enderror">
                    <option value="">Select a question bank</option>
                    @foreach($banksList as $b)
                    <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->questions_count ?? 0 }} questions)</option>
                    @endforeach
                </select>
                @error('exam_bank_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                @if($banksList->isEmpty())
                <p class="mt-1 text-xs text-amber-600">Create a question bank first (Question banks tab).</p>
                @endif
            </div>
            <div>
                <label class="text-sm font-medium">Class arm *</label>
                <select wire:model.live="exam_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('exam_section_id') border-red-500 @enderror">
                    <option value="">Select class arm</option>
                    @foreach($sections as $sec)
                    <option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>
                    @endforeach
                </select>
                @error('exam_section_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Subject</label>
                <select wire:model.live="exam_subject_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">—</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-medium">Duration (min) *</label>
                <input wire:model.live="exam_duration" type="number" min="5" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('exam_duration') border-red-500 @enderror">
                @error('exam_duration')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Questions to draw</label>
                <input wire:model.live="exam_questions_count" type="number" min="1" placeholder="All in bank" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">Starts</label>
                <input wire:model.live="exam_starts" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">Ends</label>
                <input wire:model.live="exam_ends" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('exam_ends') border-red-500 @enderror">
                @error('exam_ends')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="exam_randomize" class="rounded"> Randomize questions</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="exam_anti_cheat" class="rounded"> Anti-cheat</label>
            <div>
                <label class="text-sm font-medium">Max tab switches</label>
                <input wire:model.live="exam_max_tabs" type="number" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            </div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model.live="exam_published" class="rounded"> Published (students only see published exams for the selected class arm)</label>
            @elseif($tab==='materials')
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Title *</label>
                <input wire:model.live="mat_title" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('mat_title') border-red-500 @enderror">
                @error('mat_title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Type</label>
                <select wire:model.live="mat_type" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    @foreach($materialTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-medium">Class arm *</label>
                <select wire:model.live="mat_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('mat_section_id') border-red-500 @enderror">
                    <option value="">Select class arm</option>
                    @foreach($sections as $sec)
                    <option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>
                    @endforeach
                </select>
                @error('mat_section_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Subject</label>
                <select wire:model.live="mat_subject_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">—</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model.live="mat_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">URL (video/link/document)</label>
                <input wire:model.live="mat_url" type="url" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('mat_url') border-red-500 @enderror" placeholder="https://...">
                @error('mat_url')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model.live="mat_published" class="rounded"> Published (students only see published materials for the selected class arm)</label>
            @elseif($tab==='assignments')
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Title *</label>
                <input wire:model.live="asg_title" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('asg_title') border-red-500 @enderror">
                @error('asg_title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model.live="asg_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <div>
                <label class="text-sm font-medium">Class arm *</label>
                <select wire:model.live="asg_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('asg_section_id') border-red-500 @enderror">
                    <option value="">Select class arm</option>
                    @foreach($sections as $sec)
                    <option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>
                    @endforeach
                </select>
                @error('asg_section_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Subject</label>
                <select wire:model.live="asg_subject_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">—</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-medium">Due date *</label>
                <input wire:model.live="asg_due" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('asg_due') border-red-500 @enderror">
                @error('asg_due')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="asg_published" class="rounded"> Published (students only see published assignments for the selected class arm)</label>
            @endif
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">{{ $editingUuid ? 'Update' : 'Save' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <button type="button" wire:click="cancelForm" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    @if($tab==='banks')
    <div class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950 dark:text-indigo-200">
        To add/import questions, select a question bank from the left list.
    </div>
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            @if($banks?->count())
            <table class="min-w-full text-sm"><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($banks as $b)
                <tr wire:key="bank-{{ $b->uuid }}" class="{{ $bankUuid===$b->uuid ? 'bg-indigo-50 dark:bg-indigo-950/40' : '' }}">
                    <td class="px-4 py-3">
                        <button type="button" wire:click.prevent="selectBank('{{ $b->uuid }}')" class="font-medium text-left hover:text-indigo-600">{{ $b->name }}</button>
                        <p class="text-xs text-slate-500">{{ $b->questions_count }} questions @if(!$b->is_active)<span class="text-amber-600">· Inactive</span>@endif</p>
                    </td>
                    @if($canManage)
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <button type="button" wire:click="editBank('{{ $b->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                        <span class="mx-1 text-slate-300">|</span>
                        <button type="button" wire:click="deleteBank('{{ $b->uuid }}')" wire:confirm="Delete this question bank and all its questions?" class="text-xs text-red-600 hover:underline">Delete</button>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody></table>
            <div class="border-t px-4 py-2">{{ $banks->links() }}</div>
            @else<p class="p-6 text-slate-500">No question banks yet.</p>@endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @if($selectedBank)
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-semibold">{{ $selectedBank->name }}</h3>
                @if($canManage)
                <button wire:click="exportQuestions" type="button" class="rounded-lg border px-3 py-1.5 text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-800">Export CSV</button>
                @endif
            </div>
            @if($canManage)
            <form wire:submit="addQuestion" class="mt-4 space-y-3 rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium">{{ $editingQuestionUuid ? 'Edit question' : 'Add question' }}</p>
                    @if($editingQuestionUuid)
                    <button type="button" wire:click="cancelEditQuestion" class="text-xs text-slate-500 hover:underline">Cancel edit</button>
                    @endif
                </div>
                <div>
                    <textarea wire:model.live="q_stem" rows="2" placeholder="Question text *" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800 @error('q_stem') border-red-500 @enderror"></textarea>
                    @error('q_stem')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <select wire:model.live="q_type" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">@foreach($questionTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select>
                <textarea wire:model.live="q_options" rows="3" placeholder="Options (one per line, for MCQ)" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></textarea>
                <div>
                    <input wire:model.live="q_correct" placeholder="Correct answer *" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800 @error('q_correct') border-red-500 @enderror">
                    @error('q_correct')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <input wire:model.live="q_marks" type="number" step="0.5" min="0.5" placeholder="Marks" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800 @error('q_marks') border-red-500 @enderror">
                    @error('q_marks')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="addQuestion"
                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="addQuestion">{{ $editingQuestionUuid ? 'Update question' : 'Add question' }}</span>
                    <span wire:loading wire:target="addQuestion">Saving…</span>
                </button>
            </form>

            <form wire:submit.prevent="importQuestions" class="mt-4 space-y-3 rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                <p class="text-sm font-medium">Import questions (CSV)</p>
                <p class="text-xs text-slate-500">Headers: stem,type,options,correct_answer,marks,explanation. For MCQ options, separate values with <code>|</code> in one cell.</p>
                <input type="file" wire:model="q_import_file" accept=".csv,.txt" class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                <textarea wire:model="q_import_text" rows="4" placeholder="Or paste CSV rows here..." class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"></textarea>
                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm text-white">Import questions</button>
            </form>
            @endif
            <ul class="mt-4 max-h-96 space-y-2 overflow-y-auto">
                @foreach($selectedBank->questions as $i => $q)
                <li wire:key="q-{{ $q->uuid }}" class="rounded-lg border border-slate-100 p-3 text-sm dark:border-slate-800">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-xs text-slate-400">Q{{ $i+1 }} · {{ $q->type->label() }} · {{ $q->marks }}m</span>
                        @if($canManage)
                        <span class="shrink-0 whitespace-nowrap">
                            <button type="button" wire:click="editQuestion('{{ $q->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                            <span class="mx-1 text-slate-300">|</span>
                            <button type="button" wire:click="deleteQuestion('{{ $q->uuid }}')" wire:confirm="Delete this question?" class="text-xs text-red-600 hover:underline">Delete</button>
                        </span>
                        @endif
                    </div>
                    <p class="mt-1">{{ $q->stem }}</p>
                </li>
                @endforeach
            </ul>
            @else
            <p class="text-slate-500">Create or select a bank from the left to manage questions.</p>
            @if($canManage)
            <button wire:click="seedDefaultQuestions" type="button" class="mt-3 rounded-lg bg-indigo-600 px-3 py-1.5 text-sm text-white">Load default sample questions</button>
            @endif
            @endif
        </div>
    </div>
    @endif

    @if($tab==='exams')
    @if($selectedExam)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-white p-6 dark:border-indigo-900 dark:bg-slate-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <button type="button" wire:click="closeExamView" class="text-sm text-indigo-600 hover:underline">← Back to exams list</button>
                <h3 class="mt-2 text-xl font-bold">{{ $selectedExam->title }}</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $selectedExam->section?->schoolClass?->name }} — {{ $selectedExam->section?->name }}
                    @if($selectedExam->subject) · {{ $selectedExam->subject->name }} @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($canManage)
                <button type="button" wire:click="editExam('{{ $selectedExam->uuid }}')" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Edit exam</button>
                <button type="button" wire:click="deleteExam('{{ $selectedExam->uuid }}')" wire:confirm="Delete this exam?" class="rounded-lg border border-red-200 px-3 py-1.5 text-sm text-red-600 hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950">Delete</button>
                @endif
                <button type="button" wire:click="viewExamAnalytics('{{ $selectedExam->uuid }}')" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Quiz analytics</button>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $selectedExam->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                    {{ $selectedExam->is_published ? 'Published' : 'Draft' }}
                </span>
            </div>
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            <div><dt class="text-slate-500">Duration</dt><dd class="font-medium">{{ $selectedExam->duration_minutes }} minutes</dd></div>
            <div><dt class="text-slate-500">Questions drawn</dt><dd class="font-medium">{{ $selectedExam->questions_count ?? 'All in bank' }}</dd></div>
            <div><dt class="text-slate-500">Max attempts</dt><dd class="font-medium">{{ $selectedExam->max_attempts }}</dd></div>
            <div><dt class="text-slate-500">Pass mark</dt><dd class="font-medium">{{ $selectedExam->pass_percentage }}%</dd></div>
            <div><dt class="text-slate-500">Starts</dt><dd class="font-medium">{{ $selectedExam->starts_at?->format('M d, Y H:i') ?? 'Any time' }}</dd></div>
            <div><dt class="text-slate-500">Ends</dt><dd class="font-medium">{{ $selectedExam->ends_at?->format('M d, Y H:i') ?? 'Any time' }}</dd></div>
            <div><dt class="text-slate-500">Question bank</dt><dd class="font-medium">{{ $selectedExam->questionBank?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd class="font-medium">{{ $selectedExam->isScheduledOpen() ? 'Open for students' : 'Not open' }}</dd></div>
        </dl>

        <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-400">
            <span class="rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">Randomize questions: {{ $selectedExam->randomize_questions ? 'Yes' : 'No' }}</span>
            <span class="rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">Randomize options: {{ $selectedExam->randomize_options ? 'Yes' : 'No' }}</span>
            <span class="rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">Auto grade: {{ $selectedExam->auto_grade ? 'Yes' : 'No' }}</span>
            <span class="rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">Anti-cheat: {{ $selectedExam->anti_cheat_enabled ? 'Yes' : 'No' }} (max tabs: {{ $selectedExam->max_tab_switches }})</span>
        </div>

        @if($selectedExam->instructions)
        <div class="mt-4 rounded-xl border border-slate-100 p-4 text-sm dark:border-slate-800">
            <p class="font-medium text-slate-700 dark:text-slate-300">Instructions</p>
            <p class="mt-1 whitespace-pre-wrap text-slate-600 dark:text-slate-400">{{ $selectedExam->instructions }}</p>
        </div>
        @endif

        <div class="mt-6">
            <h4 class="font-semibold">Questions in bank ({{ $selectedExam->questionBank?->questions?->count() ?? 0 }})</h4>
            <ul class="mt-3 max-h-80 space-y-2 overflow-y-auto">
                @forelse($selectedExam->questionBank?->questions ?? [] as $i => $q)
                <li class="rounded-lg border border-slate-100 p-3 text-sm dark:border-slate-800">
                    <span class="text-xs text-slate-400">Q{{ $i + 1 }} · {{ $q->type->label() }} · {{ $q->marks }} mark(s)</span>
                    <p class="mt-1">{{ $q->stem }}</p>
                </li>
                @empty
                <li class="text-sm text-slate-500">No questions in the linked question bank.</li>
                @endforelse
            </ul>
        </div>
    </div>
    @endif

    @if($exams?->count())
    <div class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950 dark:text-indigo-100">
        Students see exams on <strong>E-Learning</strong> (<code>/student/dashboard</code>) only when: <strong>Published</strong> is checked, the <strong>class arm</strong> matches the student’s section, and the start/end window is open. Use the school switcher (top bar) before creating exams as super admin.
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Exam</th><th class="px-4 py-3 text-left">Arm</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-left">Schedule</th><th class="px-4 py-3 text-left">Duration</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($exams as $ex)
            <tr class="{{ $viewExamUuid === $ex->uuid ? 'bg-indigo-50 dark:bg-indigo-950/40' : '' }}">
                <td class="px-4 py-3 font-medium">{{ $ex->title }}</td>
                <td class="px-4 py-3">{{ $ex->section?->schoolClass?->name }} — {{ $ex->section?->name }}</td>
                <td class="px-4 py-3 text-xs">
                    @if(!$ex->is_published)
                    <span class="rounded bg-slate-200 px-2 py-0.5 text-slate-700 dark:bg-slate-700 dark:text-slate-200">Draft</span>
                    @elseif($ex->isScheduledOpen())
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Open</span>
                    @else
                    <span class="rounded bg-amber-100 px-2 py-0.5 text-amber-800 dark:bg-amber-950 dark:text-amber-200">Scheduled</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs">{{ $ex->starts_at?->format('M d H:i') ?? 'Any' }} – {{ $ex->ends_at?->format('M d H:i') ?? 'Any' }}</td>
                <td class="px-4 py-3">{{ $ex->duration_minutes }} min</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="viewExam('{{ $ex->uuid }}')" class="text-indigo-600 text-xs font-medium hover:underline">View</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="viewExamAnalytics('{{ $ex->uuid }}')" class="text-slate-600 text-xs hover:underline dark:text-slate-400">Analytics</button>
                    @if($canManage)
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="editExam('{{ $ex->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="deleteExam('{{ $ex->uuid }}')" wire:confirm="Delete this exam?" class="text-xs text-red-600 hover:underline">Delete</button>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody></table>
        <div class="border-t px-4 py-2">{{ $exams->links() }}</div>
    </div>
    @elseif(! $selectedExam)
    <p class="text-slate-500">No exams yet.</p>
    @endif
    @endif

    @if($tab==='materials' && $materials?->count())
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($materials as $m)
        <div wire:key="mat-{{ $m->uuid }}" class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <span class="text-xs uppercase text-indigo-600">{{ $m->type->label() }}</span>
            <h4 class="mt-1 font-semibold">{{ $m->title }}</h4>
            <p class="mt-1 text-xs text-slate-500">{{ $m->section?->schoolClass?->name }} — {{ $m->section?->name }} @if(!$m->is_published)<span class="text-amber-600">· Draft</span>@endif</p>
            @if($m->url)<a href="{{ $m->url }}" target="_blank" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">Open</a>@endif
            @if($canManage)
            <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                <button type="button" wire:click="editMaterial('{{ $m->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                <span class="text-slate-300">|</span>
                <button type="button" wire:click="deleteMaterial('{{ $m->uuid }}')" wire:confirm="Delete this study material?" class="text-xs text-red-600 hover:underline">Delete</button>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $materials->links() }}</div>
    @elseif($tab==='materials')<p class="text-slate-500">No materials yet.</p>@endif

    @if($selectedAssignment)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-white p-6 dark:border-indigo-900 dark:bg-slate-900">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <button type="button" wire:click="closeAssignmentView" class="text-sm text-indigo-600 hover:underline">← Back to assignments list</button>
                <h3 class="mt-2 text-xl font-bold">{{ $selectedAssignment->title }}</h3>
                <p class="text-sm text-slate-500">
                    {{ $selectedAssignment->section?->schoolClass?->name }} — {{ $selectedAssignment->section?->name }}
                    @if($selectedAssignment->subject) · {{ $selectedAssignment->subject->name }} @endif
                    · Due {{ $selectedAssignment->due_date->format('M j, Y') }}
                    · Max score {{ $selectedAssignment->max_score }}
                </p>
            </div>
            @if($canManage)
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="exportAssignmentSubmissions('{{ $selectedAssignment->uuid }}')"
                    class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700"
                >
                    Export submissions (CSV)
                </button>
                <button type="button" wire:click="editAssignment('{{ $selectedAssignment->uuid }}')" class="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-600">Edit assignment</button>
            </div>
            @endif
        </div>

        @if($selectedAssignment->description)
        <p class="mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-950">{{ $selectedAssignment->description }}</p>
        @endif

        <div class="mb-3 flex items-center justify-between">
            <h4 class="font-semibold">Student submissions ({{ $assignmentSubmissions->count() }})</h4>
            <span wire:loading wire:target="autoSaveAssignmentScore" class="text-xs text-slate-500">Saving…</span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table class="min-w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-950">
                    <tr>
                        <th class="px-4 py-3">Student</th>
                        <th class="px-4 py-3">Admission no.</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3 min-w-[220px]">Answer</th>
                        @if($canManage)
                        <th class="px-4 py-3 w-28">Score</th>
                        <th class="px-4 py-3 min-w-[160px]">Feedback</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($assignmentSubmissions as $submission)
                    <tr wire:key="asg-sub-{{ $submission->uuid }}">
                        <td class="px-4 py-3 font-medium">{{ $submission->student?->fullName() }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $submission->student?->admission_number ?? '—' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $submission->submitted_at?->format('M j, Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-400">
                            <p class="max-w-md whitespace-pre-wrap">{{ $submission->content ?: '—' }}</p>
                        </td>
                        @if($canManage)
                        <td class="px-4 py-3">
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="{{ $selectedAssignment->max_score }}"
                                wire:model="assignmentScores.{{ $submission->uuid }}.score"
                                wire:blur="autoSaveAssignmentScore('{{ $submission->uuid }}')"
                                placeholder="—"
                                class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"
                            >
                        </td>
                        <td class="px-4 py-3">
                            <textarea
                                rows="2"
                                wire:model="assignmentScores.{{ $submission->uuid }}.feedback"
                                wire:blur="autoSaveAssignmentScore('{{ $submission->uuid }}')"
                                placeholder="Optional feedback"
                                class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"
                            ></textarea>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canManage ? 6 : 4 }}" class="px-4 py-10 text-center text-slate-500">No students have submitted this assignment yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($canManage)
        <p class="mt-2 text-xs text-slate-500">Scores and feedback auto-save when you leave each field. CSV export includes each student’s answer and submission date.</p>
        @endif
    </div>
    @elseif($tab==='assignments' && $assignments?->count())
    <table class="min-w-full rounded-2xl border border-slate-200 bg-white text-sm dark:border-slate-800 dark:bg-slate-900">
        <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Title</th><th class="px-4 py-3 text-left">Arm</th><th class="px-4 py-3 text-left">Due</th><th class="px-4 py-3 text-left">Submissions</th>@if($canManage)<th class="px-4 py-3 text-right">Actions</th>@endif</tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($assignments as $a)
            <tr wire:key="asg-{{ $a->uuid }}" class="{{ $viewAssignmentUuid === $a->uuid ? 'bg-indigo-50 dark:bg-indigo-950/40' : '' }}">
                <td class="px-4 py-3 font-medium">{{ $a->title }} @if(!$a->is_published)<span class="text-xs text-amber-600">(draft)</span>@endif</td>
                <td class="px-4 py-3">{{ $a->section?->schoolClass?->name }} — {{ $a->section?->name }}</td>
                <td class="px-4 py-3">{{ $a->due_date->format('M d, Y') }}</td>
                <td class="px-4 py-3">{{ $a->submissions_count ?? 0 }}</td>
                @if($canManage)
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="viewAssignment('{{ $a->uuid }}')" class="text-xs font-semibold text-indigo-600 hover:underline">View submissions</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="editAssignment('{{ $a->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="deleteAssignment('{{ $a->uuid }}')" wire:confirm="Delete this assignment?" class="text-xs text-red-600 hover:underline">Delete</button>
                </td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $assignments->links() }}</div>
    @elseif($tab==='assignments')<p class="text-slate-500">No assignments yet.</p>@endif

    @if($tab==='analytics')
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="text-sm font-medium">Select exam</label>
            <select wire:model.live="analyticsExamUuid" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800">@foreach($examList as $ex)<option value="{{ $ex->uuid }}">{{ $ex->title }}</option>@endforeach</select>
        </div>
        @if($analytics)
        <button type="button" wire:click="exportExamAttempts" class="rounded-lg border px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-800">Export attempted students (CSV)</button>
        @endif
    </div>
    @if($analytics)
    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach(['attempts'=>'Attempts','average'=>'Avg %','highest'=>'Highest','lowest'=>'Lowest','passed'=>'Passed','flagged'=>'Flagged'] as $k=>$label)
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">{{ $label }}</p><p class="text-xl font-bold">{{ $analytics[$k] }}</p></div>
        @endforeach
    </div>
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-800">
            <h4 class="font-semibold">Students that attempted this exam</h4>
        </div>
        @if(!empty($analytics['students']))
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left">Student</th>
                        <th class="px-4 py-3 text-left">Admission No.</th>
                        <th class="px-4 py-3 text-left">Class arm</th>
                        <th class="px-4 py-3 text-left">Score</th>
                        <th class="px-4 py-3 text-left">Percentage</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($analytics['students'] as $row)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $row['student_name'] }}</td>
                        <td class="px-4 py-3">{{ $row['admission_number'] }}</td>
                        <td class="px-4 py-3">{{ $row['section'] }}</td>
                        <td class="px-4 py-3">{{ $row['score'] }} / {{ $row['max_score'] }}</td>
                        <td class="px-4 py-3">{{ $row['percentage'] }}@if($row['percentage'] !== '—')%@endif</td>
                        <td class="px-4 py-3">{{ $row['status'] }}</td>
                        <td class="px-4 py-3">{{ $row['submitted_at'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="p-4 text-sm text-slate-500">No student has attempted this exam yet.</p>
        @endif
    </div>
    @endif
    @endif
</div>
