<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->string('code', 30)->nullable()->after('name');
            $table->foreignId('academic_term_id')->nullable()->after('class_id')->constrained()->nullOnDelete();
        });

        Schema::create('fee_scholarships', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('percentage');
            $table->decimal('value', 12, 2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('fees', function (Blueprint $table) {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');
            $table->foreignId('scholarship_id')->nullable()->after('fee_structure_id')->constrained('fee_scholarships')->nullOnDelete();
            $table->string('invoice_number')->nullable()->unique()->after('status');
            $table->text('notes')->nullable()->after('invoice_number');
            $table->timestamp('reminder_sent_at')->nullable()->after('notes');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway')->nullable()->after('method');
            $table->string('gateway_reference')->nullable()->after('gateway');
            $table->string('receipt_number')->nullable()->unique()->after('transaction_id');
            $table->string('invoice_number')->nullable()->after('receipt_number');
            $table->json('metadata')->nullable()->after('notes');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('reference')->nullable();
            $table->string('status')->default('approved');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salary_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('period_label');
            $table->date('payment_date');
            $table->string('method')->default('bank_transfer');
            $table->string('status')->default('paid');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('finance_transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('loggable_type')->nullable();
            $table->unsignedBigInteger('loggable_id')->nullable();
            $table->string('action');
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['loggable_type', 'loggable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transaction_logs');
        Schema::dropIfExists('salary_payments');
        Schema::dropIfExists('expenses');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['gateway', 'gateway_reference', 'receipt_number', 'invoice_number', 'metadata']);
        });

        Schema::table('fees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('scholarship_id');
            $table->dropColumn(['discount_amount', 'invoice_number', 'notes', 'reminder_sent_at']);
        });

        Schema::dropIfExists('fee_scholarships');

        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_term_id');
            $table->dropColumn('code');
        });
    }
};
