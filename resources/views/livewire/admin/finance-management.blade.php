<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Finance Management</h2>
            <p class="text-sm text-slate-500">Fees, payments, expenses, salaries & reports</p>
        </div>
        @if($canManage && in_array($tab, ['structures','scholarships','assign','payments','expenses','salaries']))
        <button wire:click="openCreate" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            {{ $tab === 'payments' ? 'Record payment' : ($tab === 'assign' ? 'Assign fee' : 'Add new') }}
        </button>
        @endif
        @if($canManage && $tab === 'fees')
        <button wire:click="$set('tab', 'assign'); $set('showForm', true)" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Assign fee</button>
        @endif
        @if($canManage && $tab === 'fees')
        <button wire:click="sendReminders" type="button" class="rounded-lg border border-amber-300 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-50 dark:border-amber-700 dark:text-amber-200">Send reminders</button>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach([
            'overview' => 'Overview',
            'structures' => 'Fee setup',
            'fees' => 'Student fees',
            'payments' => 'Payments',
            'scholarships' => 'Discounts',
            'expenses' => 'Expenses',
            'salaries' => 'Salaries',
            'logs' => 'Transaction logs',
        ] as $key => $label)
        <button wire:click="$set('tab', '{{ $key }}')" type="button"
            class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab === $key ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'overview' && !empty($overview))
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Collected</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $currency }}{{ number_format($overview['collected'] ?? 0, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Outstanding</p>
            <p class="mt-1 text-2xl font-bold text-rose-600">{{ $currency }}{{ number_format($overview['outstanding'] ?? 0, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Debtors</p>
            <p class="mt-1 text-2xl font-bold">{{ $overview['debtors'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Expenses (MTD)</p>
            <p class="mt-1 text-2xl font-bold">{{ $currency }}{{ number_format($overview['expenses_mtd'] ?? 0, 2) }}</p>
        </div>
    </div>
    @if(count($gatewaysEnabled))
    <p class="mt-4 text-sm text-slate-500">Payment APIs configured: {{ collect($gatewaysEnabled)->map->label()->join(', ') }}.</p>
    @endif
    @if(!($schoolFeeOnlineEnabled ?? false))
    <p class="mt-2 text-sm text-indigo-700 dark:text-indigo-300">Parent school fees use <strong>bank transfer</strong>. Configure bank details under the Fee setup tab. Online fee payments are disabled even when payment APIs are configured.</p>
    @else
    <p class="mt-2 text-sm text-emerald-700 dark:text-emerald-300">Online fee payments are enabled for parents (SCHOOL_FEE_ONLINE_PAYMENTS=true).</p>
    @endif
    @endif

    @if($showForm && $canManage)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} {{ ucfirst($tab) }}</h3>
        <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
            @if($tab === 'structures')
            <div><label class="text-sm font-medium">Name *</label><input wire:model="form_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Code</label><input wire:model="form_code" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Amount *</label><input wire:model="form_amount" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Frequency</label><select wire:model="form_frequency" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="term">Per term</option><option value="monthly">Monthly</option><option value="annual">Annual</option><option value="once">One-time</option></select></div>
            <div><label class="text-sm font-medium">Class</label><select wire:model="form_class_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Term</label><select wire:model="form_term_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Any</option>@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="form_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form_is_active" class="rounded"> Active</label>
            @elseif($tab === 'scholarships')
            <div><label class="text-sm font-medium">Name *</label><input wire:model="sch_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Type *</label><select wire:model="sch_type" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($scholarshipTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Value *</label><input wire:model="sch_value" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="sch_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="sch_active" class="rounded"> Active</label>
            @elseif($tab === 'assign')
            <div><label class="text-sm font-medium">Student *</label><select wire:model="assign_student_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->fullName() }} ({{ $s->admission_number }})</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Fee structure *</label><select wire:model="assign_structure_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option>@foreach($structuresList as $st)<option value="{{ $st->id }}">{{ $st->name }} — {{ $currency }}{{ number_format($st->amount, 2) }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Override amount</label><input wire:model="assign_amount" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Leave blank for default"></div>
            <div><label class="text-sm font-medium">Scholarship</label><select wire:model="assign_scholarship_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">None</option>@foreach($scholarshipsList as $sc)<option value="{{ $sc->id }}">{{ $sc->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Due date</label><input wire:model="assign_due_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @elseif($tab === 'payments')
            <div class="sm:col-span-2"><label class="text-sm font-medium">Fee invoice *</label><select wire:model="pay_fee_uuid" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select outstanding fee</option>@foreach($feesForPayment as $f)@if($f->balance() > 0)<option value="{{ $f->uuid }}">{{ $f->student?->fullName() }} — {{ $f->invoice_number }} ({{ $currency }}{{ number_format($f->balance(), 2) }})</option>@endif @endforeach</select></div>
            <div><label class="text-sm font-medium">Amount *</label><input wire:model="pay_amount" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Method *</label><select wire:model="pay_method" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($paymentMethods as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Notes</label><input wire:model="pay_notes" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @elseif($tab === 'expenses')
            <div><label class="text-sm font-medium">Category *</label><input wire:model="exp_category" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="e.g. Utilities"></div>
            <div><label class="text-sm font-medium">Amount *</label><input wire:model="exp_amount" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description *</label><input wire:model="exp_description" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Date *</label><input wire:model="exp_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Reference</label><input wire:model="exp_reference" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @elseif($tab === 'salaries')
            <div><label class="text-sm font-medium">Teacher *</label><select wire:model="sal_teacher_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->user?->name ?? $t->employee_id }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Amount *</label><input wire:model="sal_amount" type="number" step="0.01" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Period *</label><input wire:model="sal_period" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="e.g. May 2026"></div>
            <div><label class="text-sm font-medium">Payment date *</label><input wire:model="sal_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
                <button type="button" wire:click="resetForm" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    @if($tab !== 'overview')
    @if($tab === 'structures')
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-lg font-semibold">Bank transfer & proof of payment</h3>
                <p class="mt-1 text-sm text-slate-500">These details are shown to parents on the Fees page. School fee online payments are disabled — parents pay by bank transfer and submit proof via WhatsApp.</p>
            </div>
        </div>
        @if($canManage)
        <form wire:submit="savePaymentSettings" class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">Bank name</label>
                <input wire:model="pay_bank_name" type="text" placeholder="e.g. GTBank" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                @error('pay_bank_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Account name</label>
                <input wire:model="pay_account_name" type="text" placeholder="School account name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                @error('pay_account_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Account number</label>
                <input wire:model="pay_account_number" type="text" placeholder="0123456789" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                @error('pay_account_number')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Branch (optional)</label>
                <input wire:model="pay_bank_branch" type="text" placeholder="Branch name or sort code" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                @error('pay_bank_branch')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">WhatsApp number for proof</label>
                <input wire:model="pay_whatsapp_number" type="text" placeholder="+2348012345678" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800">
                <p class="mt-1 text-xs text-slate-500">Parents will use this to send payment receipts/screenshots.</p>
                @error('pay_whatsapp_number')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Payment instructions (optional)</label>
                <textarea wire:model="pay_payment_instructions" rows="3" placeholder="Include student name and invoice number in transfer narration..." class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-800"></textarea>
                @error('pay_payment_instructions')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save payment details</button>
            </div>
        </form>
        @else
        <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Bank</dt><dd class="font-medium">{{ $pay_bank_name ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Account name</dt><dd class="font-medium">{{ $pay_account_name ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Account number</dt><dd class="font-medium">{{ $pay_account_number ?: '—' }}</dd></div>
            <div>
                <dt class="text-slate-500">WhatsApp</dt>
                <dd class="font-medium">
                    @if(filled($pay_whatsapp_number))
                        @php
                            $adminWaDigits = preg_replace('/\D/', '', $pay_whatsapp_number);
                            $adminWaUrl = $adminWaDigits !== '' ? 'https://wa.me/'.$adminWaDigits : null;
                        @endphp
                        @if($adminWaUrl)
                        <a href="{{ $adminWaUrl }}" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:underline">{{ $pay_whatsapp_number }}</a>
                        @else
                        {{ $pay_whatsapp_number }}
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>
        @endif
    </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-3">
        @if(in_array($tab, ['structures','fees','payments']))
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search…" class="rounded-lg border-slate-300 dark:bg-slate-800 sm:w-64">
        @endif
        @if($tab === 'fees')
        <select wire:model.live="filterStatus" class="rounded-lg border-slate-300 text-sm dark:bg-slate-800"><option value="">All statuses</option><option value="pending">Pending</option><option value="partial">Partial</option><option value="paid">Paid</option><option value="overdue">Overdue</option></select>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="filterDebtors" class="rounded"> Debtors only</label>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        @if($tab === 'structures' && $structures?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Name</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Amount</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Class</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($structures as $row)
                <tr><td class="px-4 py-3 font-medium">{{ $row->name }}@if($row->code) <span class="text-slate-400">({{ $row->code }})</span>@endif</td><td class="px-4 py-3">{{ $currency }}{{ number_format($row->amount, 2) }}</td><td class="px-4 py-3 text-sm">{{ $row->schoolClass?->name ?? 'All' }}</td>
                <td class="px-4 py-3 text-right text-sm">@if($canManage)<button wire:click="openEdit('{{ $row->uuid }}')" class="text-indigo-600">Edit</button><button wire:click="delete('{{ $row->uuid }}')" wire:confirm="Delete?" class="ml-2 text-rose-600">Delete</button>@endif</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $structures->links() }}</div>
        @elseif($tab === 'fees' && $fees?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Student</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Invoice</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Due</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Balance</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Status</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($fees as $fee)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $fee->student?->fullName() }}</td>
                    <td class="px-4 py-3 text-sm"><a href="{{ route('finance.invoice', $fee) }}" class="text-indigo-600 hover:underline" target="_blank">{{ $fee->invoice_number }}</a></td>
                    <td class="px-4 py-3 text-sm">{{ $currency }}{{ number_format($fee->netAmount(), 2) }}</td>
                    <td class="px-4 py-3 text-sm font-medium">{{ $currency }}{{ number_format($fee->balance(), 2) }}</td>
                    <td class="px-4 py-3"><span class="rounded-full bg-{{ $fee->status->color() }}-100 px-2 py-0.5 text-xs text-{{ $fee->status->color() }}-800">{{ $fee->status->label() }}</span></td>
                    <td class="px-4 py-3 text-right text-sm">@if($canManage && $fee->balance() > 0)<button wire:click="openPaymentForm('{{ $fee->uuid }}')" class="text-indigo-600">Record pay</button>@endif</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $fees->links() }}</div>
        @elseif($tab === 'payments' && $payments?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Receipt</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Student</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Amount</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Method</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Date</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">Receipt</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($payments as $pay)
                <tr>
                    <td class="px-4 py-3 font-mono text-sm">{{ $pay->receipt_number ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $pay->student?->fullName() }}</td>
                    <td class="px-4 py-3">{{ $currency }}{{ number_format($pay->amount, 2) }}</td>
                    <td class="px-4 py-3 text-sm">{{ $pay->method?->label() ?? $pay->method }}</td>
                    <td class="px-4 py-3 text-sm">{{ $pay->paid_at?->format('M d, Y') ?? 'Pending' }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('finance.receipt', $pay) }}" target="_blank" class="text-indigo-600 text-sm hover:underline">PDF</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $payments->links() }}</div>
        @elseif($tab === 'scholarships' && $scholarships?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Name</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Type</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Value</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($scholarships as $sc)
                <tr><td class="px-4 py-3 font-medium">{{ $sc->name }}</td><td class="px-4 py-3">{{ $sc->type->label() }}</td><td class="px-4 py-3">{{ $sc->type->value === 'percentage' ? $sc->value.'%' : $currency.number_format($sc->value, 2) }}</td>
                <td class="px-4 py-3 text-right">@if($canManage)<button wire:click="openEdit('{{ $sc->uuid }}')" class="text-indigo-600">Edit</button>@endif</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $scholarships->links() }}</div>
        @elseif($tab === 'expenses' && $expenses?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Date</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Category</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Description</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Amount</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($expenses as $ex)
                <tr><td class="px-4 py-3 text-sm">{{ $ex->expense_date->format('M d, Y') }}</td><td class="px-4 py-3">{{ $ex->category }}</td><td class="px-4 py-3">{{ $ex->description }}</td><td class="px-4 py-3">{{ $currency }}{{ number_format($ex->amount, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $expenses->links() }}</div>
        @elseif($tab === 'salaries' && $salaries?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Teacher</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Period</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Amount</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Date</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($salaries as $sal)
                <tr><td class="px-4 py-3">{{ $sal->teacher?->user?->name }}</td><td class="px-4 py-3">{{ $sal->period_label }}</td><td class="px-4 py-3">{{ $currency }}{{ number_format($sal->amount, 2) }}</td><td class="px-4 py-3 text-sm">{{ $sal->payment_date->format('M d, Y') }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $salaries->links() }}</div>
        @elseif($tab === 'logs' && $logs?->count())
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">When</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Action</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">Description</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">User</th></tr></thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @foreach($logs as $log)
                <tr><td class="px-4 py-3 text-sm text-slate-500">{{ $log->created_at->format('M d H:i') }}</td><td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td><td class="px-4 py-3 text-sm">{{ $log->description }}</td><td class="px-4 py-3 text-sm">{{ $log->user?->name ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $logs->links() }}</div>
        @else
        <p class="px-4 py-10 text-center text-slate-500">No records yet.</p>
        @endif
    </div>
    @endif
</div>
