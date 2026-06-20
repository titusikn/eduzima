<?php

namespace App\Services;

use App\Enums\FeeStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\Fee;
use App\Models\FeeScholarship;
use App\Models\FeeStructure;
use App\Models\FinanceTransactionLog;
use App\Models\Payment;
use App\Models\SalaryPayment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceService
{
    public function overview(int $schoolId): array
    {
        $fees = Fee::withoutGlobalScopes()->where('school_id', $schoolId);
        $payments = Payment::withoutGlobalScopes()->where('school_id', $schoolId);

        $collected = (clone $payments)->where('status', PaymentStatus::Completed)->sum('amount');
        $outstanding = Fee::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->get()
            ->sum(fn (Fee $f) => $f->balance());

        return [
            'collected' => (float) $collected,
            'outstanding' => (float) $outstanding,
            'debtors' => (clone $fees)->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])->distinct('student_id')->count('student_id'),
            'expenses_mtd' => (float) Expense::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->whereMonth('expense_date', now()->month)
                ->sum('amount'),
            'salaries_mtd' => (float) SalaryPayment::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->whereMonth('payment_date', now()->month)
                ->sum('amount'),
        ];
    }

    public function paginateStructures(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = FeeStructure::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['schoolClass', 'academicTerm']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'ilike', $term)->orWhere('code', 'ilike', $term));
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveStructure(School $school, array $data, ?FeeStructure $structure = null): FeeStructure
    {
        $payload = [
            'school_id' => $school->id,
            'class_id' => $data['class_id'] ?: null,
            'academic_term_id' => $data['academic_term_id'] ?: null,
            'code' => $data['code'] ?? null,
            'name' => $data['name'],
            'amount' => $data['amount'],
            'frequency' => $data['frequency'] ?? 'term',
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($structure) {
            $structure->update($payload);
            $record = $structure->fresh();
        } else {
            $record = FeeStructure::withoutGlobalScopes()->create($payload);
        }

        $this->log($school->id, 'fee_structure.saved', "Fee structure {$record->name} saved", $record);

        return $record;
    }

    public function paginateFees(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Fee::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['student.section.schoolClass', 'feeStructure', 'scholarship']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['debtors_only'])) {
            $query->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue]);
        }

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->whereHas('student', fn ($q) => $q
                ->where('first_name', 'ilike', $term)
                ->orWhere('last_name', 'ilike', $term)
                ->orWhere('admission_number', 'ilike', $term));
        }

        return $query->latest()->paginate($perPage);
    }

    public function assignFee(School $school, array $data, User $actor): Fee
    {
        return DB::transaction(function () use ($school, $data, $actor) {
            $student = Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('id', $data['student_id'])
                ->firstOrFail();

            $structure = FeeStructure::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('id', $data['fee_structure_id'])
                ->firstOrFail();

            $amount = (float) ($data['amount'] ?? $structure->amount);
            $discount = 0.0;
            $scholarshipId = $data['scholarship_id'] ?? null;

            if ($scholarshipId) {
                $scholarship = FeeScholarship::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('id', $scholarshipId)
                    ->firstOrFail();
                $discount = $scholarship->calculateDiscount($amount);
            } elseif (! empty($data['discount_amount'])) {
                $discount = min((float) $data['discount_amount'], $amount);
            }

            $fee = Fee::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'fee_structure_id' => $structure->id,
                'scholarship_id' => $scholarshipId,
                'amount' => $amount,
                'discount_amount' => $discount,
                'paid_amount' => 0,
                'due_date' => $data['due_date'] ?? null,
                'status' => FeeStatus::Pending,
                'invoice_number' => $this->nextInvoiceNumber($school->id),
                'notes' => $data['notes'] ?? null,
            ]);

            $fee->recalculateStatus();
            $this->log($school->id, 'fee.assigned', "Fee assigned to {$student->fullName()}", $fee, $actor);

            return $fee->load(['student', 'feeStructure', 'scholarship']);
        });
    }

    public function recordPayment(School $school, Fee $fee, array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($school, $fee, $data, $actor) {
            abort_unless($fee->school_id === $school->id, 404);

            $amount = (float) $data['amount'];
            abort_if($amount <= 0, 422, 'Payment amount must be greater than zero.');
            abort_if($amount > $fee->balance(), 422, 'Amount exceeds outstanding balance.');

            $method = PaymentMethod::from($data['method'] ?? PaymentMethod::Cash->value);

            $payment = Payment::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'fee_id' => $fee->id,
                'student_id' => $fee->student_id,
                'amount' => $amount,
                'method' => $method,
                'gateway' => $data['gateway'] ?? null,
                'gateway_reference' => $data['gateway_reference'] ?? null,
                'transaction_id' => $data['transaction_id'] ?? Str::upper(Str::random(12)),
                'receipt_number' => $this->nextReceiptNumber($school->id),
                'invoice_number' => $fee->invoice_number,
                'status' => PaymentStatus::Completed,
                'received_by' => $actor->id,
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            $fee->increment('paid_amount', $amount);
            $fee->refresh()->recalculateStatus();

            $this->log($school->id, 'payment.recorded', "Payment {$payment->receipt_number} recorded", $payment, $actor);

            return $payment->load(['fee', 'student']);
        });
    }

    public function completeOnlinePayment(Payment $payment, array $gatewayData = []): Payment
    {
        return DB::transaction(function () use ($payment, $gatewayData) {
            if ($payment->status === PaymentStatus::Completed) {
                return $payment;
            }

            $payment->update([
                'status' => PaymentStatus::Completed,
                'paid_at' => now(),
                'metadata' => array_merge($payment->metadata ?? [], $gatewayData),
            ]);

            $fee = $payment->fee;
            $fee->increment('paid_amount', $payment->amount);
            $fee->refresh()->recalculateStatus();

            $this->log($payment->school_id, 'payment.online_completed', "Online payment {$payment->receipt_number} confirmed", $payment);

            return $payment->fresh();
        });
    }

    public function createPendingOnlinePayment(School $school, Fee $fee, PaymentMethod $method, float $amount, User $payer): Payment
    {
        return Payment::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'fee_id' => $fee->id,
            'student_id' => $fee->student_id,
            'amount' => $amount,
            'method' => $method,
            'gateway' => $method->value,
            'transaction_id' => 'PND-'.Str::upper(Str::random(14)),
            'receipt_number' => $this->nextReceiptNumber($school->id),
            'invoice_number' => $fee->invoice_number,
            'status' => PaymentStatus::Pending,
            'received_by' => null,
            'paid_at' => null,
            'notes' => "Initiated by {$payer->email}",
        ]);
    }

    public function paginatePayments(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Payment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['student', 'fee.feeStructure', 'receiver']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }

        return $query->latest('paid_at')->latest()->paginate($perPage);
    }

    public function paginateScholarships(int $schoolId, int $perPage = 10): LengthAwarePaginator
    {
        return FeeScholarship::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function saveScholarship(School $school, array $data, ?FeeScholarship $scholarship = null): FeeScholarship
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'value' => $data['value'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($scholarship) {
            $scholarship->update($payload);

            return $scholarship->fresh();
        }

        return FeeScholarship::withoutGlobalScopes()->create($payload);
    }

    public function paginateExpenses(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Expense::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('recorder');

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        return $query->latest('expense_date')->paginate($perPage);
    }

    public function saveExpense(School $school, array $data, User $actor, ?Expense $expense = null): Expense
    {
        $payload = [
            'school_id' => $school->id,
            'category' => $data['category'],
            'description' => $data['description'],
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'reference' => $data['reference'] ?? null,
            'status' => $data['status'] ?? 'approved',
            'recorded_by' => $actor->id,
            'notes' => $data['notes'] ?? null,
        ];

        if ($expense) {
            $expense->update($payload);

            return $expense->fresh();
        }

        return Expense::withoutGlobalScopes()->create($payload);
    }

    public function paginateSalaries(int $schoolId, int $perPage = 15): LengthAwarePaginator
    {
        return SalaryPayment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['teacher.user', 'payer'])
            ->latest('payment_date')
            ->paginate($perPage);
    }

    public function recordSalary(School $school, array $data, User $actor): SalaryPayment
    {
        return SalaryPayment::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'teacher_id' => $data['teacher_id'],
            'amount' => $data['amount'],
            'period_label' => $data['period_label'],
            'payment_date' => $data['payment_date'],
            'method' => $data['method'] ?? 'bank_transfer',
            'status' => $data['status'] ?? 'paid',
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'paid_by' => $actor->id,
        ]);
    }

    public function paginateLogs(int $schoolId, int $perPage = 20): LengthAwarePaginator
    {
        return FinanceTransactionLog::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('user')
            ->latest()
            ->paginate($perPage);
    }

    public function sendReminders(School $school): int
    {
        $fees = Fee::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])
            ->where(fn ($q) => $q->whereNull('reminder_sent_at')->orWhere('reminder_sent_at', '<', now()->subDays(7)))
            ->with('student.parent.user')
            ->get();

        $count = 0;
        foreach ($fees as $fee) {
            $fee->update(['reminder_sent_at' => now()]);
            $this->log($school->id, 'fee.reminder', "Payment reminder for invoice {$fee->invoice_number}", $fee);
            $count++;
        }

        return $count;
    }

    public function findByUuid(string $modelClass, string $uuid, int $schoolId): ?Model
    {
        return $modelClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->first();
    }

    public function nextInvoiceNumber(int $schoolId): string
    {
        $seq = Fee::withoutGlobalScopes()->where('school_id', $schoolId)->count() + 1;

        return 'INV-'.str_pad((string) $schoolId, 3, '0', STR_PAD_LEFT).'-'.now()->format('ym').'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public function nextReceiptNumber(int $schoolId): string
    {
        $seq = Payment::withoutGlobalScopes()->where('school_id', $schoolId)->count() + 1;

        return 'RCP-'.str_pad((string) $schoolId, 3, '0', STR_PAD_LEFT).'-'.now()->format('ym').'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public function log(int $schoolId, string $action, string $description, ?Model $model = null, ?User $user = null, array $metadata = []): void
    {
        FinanceTransactionLog::withoutGlobalScopes()->create([
            'school_id' => $schoolId,
            'loggable_type' => $model ? $model::class : null,
            'loggable_id' => $model?->getKey(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'user_id' => $user?->id ?? auth()->id(),
        ]);
    }
}
