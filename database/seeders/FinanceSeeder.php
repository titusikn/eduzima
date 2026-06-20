<?php

namespace Database\Seeders;

use App\Enums\FeeStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScholarshipType;
use App\Models\Fee;
use App\Models\FeeScholarship;
use App\Models\FeeStructure;
use App\Models\FinanceTransactionLog;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\FinanceService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            $this->seedWarn('FinanceSeeder: no school found.');

            return;
        }

        $service = app(FinanceService::class);

        $structure = FeeStructure::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Tuition — Term 2'],
            ['amount' => 175000, 'frequency' => 'term', 'code' => 'TUI-T2', 'is_active' => true],
        );

        $scholarship = FeeScholarship::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Sibling discount'],
            ['type' => ScholarshipType::Percentage, 'value' => 10, 'is_active' => true],
        );

        $student = Student::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if ($student) {
            $fee = Fee::withoutGlobalScopes()->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'fee_structure_id' => $structure->id,
                ],
                [
                    'amount' => 175000,
                    'discount_amount' => 0,
                    'paid_amount' => 50000,
                    'due_date' => now()->addWeeks(3),
                    'status' => FeeStatus::Partial,
                    'invoice_number' => $service->nextInvoiceNumber($school->id),
                ],
            );

            if (! Payment::withoutGlobalScopes()->where('fee_id', $fee->id)->exists()) {
                Payment::withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'fee_id' => $fee->id,
                    'student_id' => $student->id,
                    'amount' => 50000,
                    'method' => PaymentMethod::BankTransfer,
                    'status' => PaymentStatus::Completed,
                    'transaction_id' => 'BNK-DEMO-001',
                    'receipt_number' => $service->nextReceiptNumber($school->id),
                    'invoice_number' => $fee->invoice_number,
                    'paid_at' => now()->subDays(5),
                ]);
            }
        }

        $teacher = Teacher::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if ($teacher) {
            \App\Models\SalaryPayment::withoutGlobalScopes()->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'teacher_id' => $teacher->id,
                    'period_label' => now()->format('F Y'),
                ],
                [
                    'amount' => $teacher->salary ?? 250000,
                    'payment_date' => now()->startOfMonth(),
                    'method' => 'bank_transfer',
                    'status' => 'paid',
                ],
            );
        }

        \App\Models\Expense::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'description' => 'Electricity bill — campus'],
            [
                'category' => 'Utilities',
                'amount' => 45000,
                'expense_date' => now()->subDays(10),
                'status' => 'approved',
            ],
        );

        $this->seedInfo("FinanceSeeder: demo finance data for {$school->name}.");
    }
}
