<?php

namespace App\Livewire\Admin;

use App\Enums\PaymentMethod;
use App\Enums\ScholarshipType;
use App\Models\Expense;
use App\Models\Fee;
use App\Models\FeeScholarship;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SalaryPayment;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\FinanceService;
use App\Services\PaymentGatewayService;
use App\Services\SchoolConfigurationService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Finance Management')]
class FinanceManagement extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'overview';

    public string $search = '';

    public string $filterStatus = '';

    public bool $filterDebtors = false;

    public bool $showForm = false;

    public ?string $editingUuid = null;

    // Fee structure form
    public string $form_name = '';

    public string $form_code = '';

    public string $form_amount = '';

    public string $form_frequency = 'term';

    public string $form_description = '';

    public bool $form_is_active = true;

    public ?int $form_class_id = null;

    public ?int $form_term_id = null;

    // Assign fee form
    public ?int $assign_student_id = null;

    public ?int $assign_structure_id = null;

    public string $assign_amount = '';

    public ?int $assign_scholarship_id = null;

    public string $assign_due_date = '';

    public string $assign_notes = '';

    // Record payment form
    public ?string $pay_fee_uuid = null;

    public string $pay_amount = '';

    public string $pay_method = 'cash';

    public string $pay_notes = '';

    // Scholarship form
    public string $sch_name = '';

    public string $sch_type = 'percentage';

    public string $sch_value = '';

    public string $sch_description = '';

    public bool $sch_active = true;

    // Expense form
    public string $exp_category = '';

    public string $exp_description = '';

    public string $exp_amount = '';

    public string $exp_date = '';

    public string $exp_reference = '';

    // Salary form
    public ?int $sal_teacher_id = null;

    public string $sal_amount = '';

    public string $sal_period = '';

    public string $sal_date = '';

    public string $sal_method = 'bank_transfer';

    // Bank transfer / proof of payment (shown to parents)
    public string $pay_bank_name = '';

    public string $pay_account_name = '';

    public string $pay_account_number = '';

    public string $pay_bank_branch = '';

    public string $pay_payment_instructions = '';

    public string $pay_whatsapp_number = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('fees.view'), 403);
        $this->exp_date = now()->format('Y-m-d');
        $this->sal_date = now()->format('Y-m-d');
        $this->assign_due_date = now()->addMonth()->format('Y-m-d');
        $this->loadPaymentSettings();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->resetForm();
        if ($this->tab === 'structures') {
            $this->loadPaymentSettings();
        }
    }

    protected function loadPaymentSettings(): void
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return;
        }

        $settings = app(SchoolConfigurationService::class)->getFinanceSettings($school);
        $this->pay_bank_name = $settings['bank_name'] ?? '';
        $this->pay_account_name = $settings['account_name'] ?? '';
        $this->pay_account_number = $settings['account_number'] ?? '';
        $this->pay_bank_branch = $settings['bank_branch'] ?? '';
        $this->pay_payment_instructions = $settings['payment_instructions'] ?? '';
        $this->pay_whatsapp_number = $settings['whatsapp_number'] ?? '';
    }

    public function savePaymentSettings(SchoolConfigurationService $config, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate([
            'pay_bank_name' => 'nullable|string|max:150',
            'pay_account_name' => 'nullable|string|max:150',
            'pay_account_number' => 'nullable|string|max:50',
            'pay_bank_branch' => 'nullable|string|max:150',
            'pay_payment_instructions' => 'nullable|string|max:1000',
            'pay_whatsapp_number' => 'nullable|string|max:20',
        ]);

        $config->updateFinance($school, [
            'bank_name' => $this->pay_bank_name,
            'account_name' => $this->pay_account_name,
            'account_number' => $this->pay_account_number,
            'bank_branch' => $this->pay_bank_branch,
            'payment_instructions' => $this->pay_payment_instructions,
            'whatsapp_number' => $this->pay_whatsapp_number,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Bank transfer details saved.');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(string $uuid): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $school = app(SchoolSettingsService::class)->currentSchool();
        abort_unless($school, 404);

        $service = app(FinanceService::class);
        $record = match ($this->tab) {
            'structures' => $service->findByUuid(FeeStructure::class, $uuid, $school->id),
            'scholarships' => $service->findByUuid(FeeScholarship::class, $uuid, $school->id),
            default => null,
        };

        abort_unless($record, 404);
        $this->editingUuid = $uuid;

        if ($record instanceof FeeStructure) {
            $this->form_name = $record->name;
            $this->form_code = $record->code ?? '';
            $this->form_amount = (string) $record->amount;
            $this->form_frequency = $record->frequency;
            $this->form_description = $record->description ?? '';
            $this->form_is_active = $record->is_active;
            $this->form_class_id = $record->class_id;
            $this->form_term_id = $record->academic_term_id;
        }

        if ($record instanceof FeeScholarship) {
            $this->sch_name = $record->name;
            $this->sch_type = $record->type->value;
            $this->sch_value = (string) $record->value;
            $this->sch_description = $record->description ?? '';
            $this->sch_active = $record->is_active;
        }

        $this->showForm = true;
    }

    public function save(FinanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        match ($this->tab) {
            'structures' => $this->saveStructure($service, $school),
            'scholarships' => $this->saveScholarship($service, $school),
            'assign' => $this->saveAssignFee($service, $school),
            'payments' => $this->savePayment($service, $school),
            'expenses' => $this->saveExpense($service, $school),
            'salaries' => $this->saveSalary($service, $school),
            default => null,
        };
    }

    protected function saveStructure(FinanceService $service, $school): void
    {
        $this->validate([
            'form_name' => 'required|string|max:150',
            'form_amount' => 'required|numeric|min:0',
            'form_frequency' => 'required|string|max:30',
        ]);

        $record = $this->editingUuid
            ? $service->findByUuid(FeeStructure::class, $this->editingUuid, $school->id)
            : null;

        $service->saveStructure($school, [
            'name' => $this->form_name,
            'code' => $this->form_code,
            'amount' => $this->form_amount,
            'frequency' => $this->form_frequency,
            'description' => $this->form_description,
            'is_active' => $this->form_is_active,
            'class_id' => $this->form_class_id,
            'academic_term_id' => $this->form_term_id,
        ], $record);

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Fee structure saved.');
    }

    protected function saveScholarship(FinanceService $service, $school): void
    {
        $this->validate([
            'sch_name' => 'required|string|max:150',
            'sch_type' => 'required|in:percentage,fixed',
            'sch_value' => 'required|numeric|min:0',
        ]);

        $record = $this->editingUuid
            ? $service->findByUuid(FeeScholarship::class, $this->editingUuid, $school->id)
            : null;

        $service->saveScholarship($school, [
            'name' => $this->sch_name,
            'type' => $this->sch_type,
            'value' => $this->sch_value,
            'description' => $this->sch_description,
            'is_active' => $this->sch_active,
        ], $record);

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Scholarship/discount saved.');
    }

    protected function saveAssignFee(FinanceService $service, $school): void
    {
        $this->validate([
            'assign_student_id' => 'required|exists:students,id',
            'assign_structure_id' => 'required|exists:fee_structures,id',
            'assign_amount' => 'nullable|numeric|min:0',
            'assign_due_date' => 'nullable|date',
        ]);

        $service->assignFee($school, [
            'student_id' => $this->assign_student_id,
            'fee_structure_id' => $this->assign_structure_id,
            'amount' => $this->assign_amount ?: null,
            'scholarship_id' => $this->assign_scholarship_id,
            'due_date' => $this->assign_due_date,
            'notes' => $this->assign_notes,
        ], auth()->user());

        $this->assign_student_id = null;
        $this->assign_structure_id = null;
        $this->assign_amount = '';
        $this->assign_scholarship_id = null;
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: 'Fee assigned to student.');
    }

    protected function savePayment(FinanceService $service, $school): void
    {
        $this->validate([
            'pay_fee_uuid' => 'required',
            'pay_amount' => 'required|numeric|min:0.01',
            'pay_method' => 'required|string',
        ]);

        $fee = $service->findByUuid(Fee::class, $this->pay_fee_uuid, $school->id);
        abort_unless($fee, 404);

        $service->recordPayment($school, $fee, [
            'amount' => $this->pay_amount,
            'method' => $this->pay_method,
            'notes' => $this->pay_notes,
        ], auth()->user());

        $this->pay_fee_uuid = null;
        $this->pay_amount = '';
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: 'Payment recorded.');
    }

    protected function saveExpense(FinanceService $service, $school): void
    {
        $this->validate([
            'exp_category' => 'required|string|max:80',
            'exp_description' => 'required|string|max:255',
            'exp_amount' => 'required|numeric|min:0',
            'exp_date' => 'required|date',
        ]);

        $service->saveExpense($school, [
            'category' => $this->exp_category,
            'description' => $this->exp_description,
            'amount' => $this->exp_amount,
            'expense_date' => $this->exp_date,
            'reference' => $this->exp_reference,
        ], auth()->user());

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Expense recorded.');
    }

    protected function saveSalary(FinanceService $service, $school): void
    {
        $this->validate([
            'sal_teacher_id' => 'required|exists:teachers,id',
            'sal_amount' => 'required|numeric|min:0',
            'sal_period' => 'required|string|max:100',
            'sal_date' => 'required|date',
        ]);

        $service->recordSalary($school, [
            'teacher_id' => $this->sal_teacher_id,
            'amount' => $this->sal_amount,
            'period_label' => $this->sal_period,
            'payment_date' => $this->sal_date,
            'method' => $this->sal_method,
        ], auth()->user());

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Salary payment recorded.');
    }

    public function openPaymentForm(string $feeUuid): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $this->pay_fee_uuid = $feeUuid;
        $school = app(SchoolSettingsService::class)->currentSchool();
        $fee = app(FinanceService::class)->findByUuid(Fee::class, $feeUuid, $school->id);
        $this->pay_amount = $fee ? (string) $fee->balance() : '';
        $this->tab = 'payments';
        $this->showForm = true;
    }

    public function sendReminders(FinanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $count = $service->sendReminders($school);
        $this->dispatch('toast', type: 'success', message: "Reminders queued for {$count} fee(s).");
    }

    public function delete(string $uuid, FinanceService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('fees.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        if ($this->tab === 'structures') {
            $record = $service->findByUuid(FeeStructure::class, $uuid, $school->id);
            abort_unless($record, 404);
            $record->delete();
        }

        $this->dispatch('toast', type: 'success', message: 'Deleted.');
    }

    public function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->form_name = '';
        $this->form_code = '';
        $this->form_amount = '';
        $this->sch_name = '';
        $this->sch_value = '';
        $this->pay_fee_uuid = null;
    }

    public function render(FinanceService $service, SchoolSettingsService $settings, PaymentGatewayService $gateways): mixed
    {
        $school = $settings->currentSchool();
        $filters = ['search' => $this->search, 'status' => $this->filterStatus, 'debtors_only' => $this->filterDebtors];

        $data = [
            'overview' => $school ? $service->overview($school->id) : [],
            'structures' => $school && $this->tab === 'structures' ? $service->paginateStructures($school->id, $filters) : null,
            'fees' => $school && $this->tab === 'fees' ? $service->paginateFees($school->id, $filters) : null,
            'feesForPayment' => $school
                ? Fee::withoutGlobalScopes()->where('school_id', $school->id)->with('student')->latest()->get()
                : collect(),
            'payments' => $school && $this->tab === 'payments' ? $service->paginatePayments($school->id, $filters) : null,
            'scholarships' => $school && $this->tab === 'scholarships' ? $service->paginateScholarships($school->id) : null,
            'expenses' => $school && $this->tab === 'expenses' ? $service->paginateExpenses($school->id, $filters) : null,
            'salaries' => $school && $this->tab === 'salaries' ? $service->paginateSalaries($school->id) : null,
            'logs' => $school && $this->tab === 'logs' ? $service->paginateLogs($school->id) : null,
            'classes' => $school ? \App\Models\SchoolClass::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'terms' => $school ? \App\Models\AcademicTerm::withoutGlobalScopes()->where('school_id', $school->id)->orderByDesc('start_date')->get() : collect(),
            'students' => $school ? Student::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('first_name')->limit(200)->get() : collect(),
            'structuresList' => $school ? FeeStructure::withoutGlobalScopes()->where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get() : collect(),
            'scholarshipsList' => $school ? FeeScholarship::withoutGlobalScopes()->where('school_id', $school->id)->where('is_active', true)->get() : collect(),
            'teachers' => $school ? Teacher::withoutGlobalScopes()->where('school_id', $school->id)->with('user')->get() : collect(),
            'paymentMethods' => PaymentMethod::cases(),
            'scholarshipTypes' => ScholarshipType::cases(),
            'gatewaysEnabled' => $gateways->availableGateways(),
            'schoolFeeOnlineEnabled' => $gateways->schoolFeeOnlinePaymentsEnabled(),
            'canManage' => auth()->user()?->can('fees.manage'),
            'currency' => config('finance.currency_symbol', '₦'),
        ];

        return view('livewire.admin.finance-management', $data);
    }
}
