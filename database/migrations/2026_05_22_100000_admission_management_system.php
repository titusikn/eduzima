<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('application_deadline')->nullable();
            $table->text('portal_intro')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('entrance_exam_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('admission_class_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedInteger('quota')->default(0);
            $table->timestamp('deadline')->nullable();
            $table->boolean('entrance_exam_required')->default(false);
            $table->timestamp('entrance_exam_at')->nullable();
            $table->string('entrance_exam_location')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'class_id']);
        });

        Schema::table('admissions', function (Blueprint $table) {
            $table->string('other_name')->nullable()->after('first_name');
            $table->string('admission_number')->nullable()->after('application_number');
            $table->string('workflow_step')->default('submitted')->after('status');
            $table->timestamp('submitted_at')->nullable()->after('workflow_step');
            $table->decimal('entrance_exam_score', 5, 2)->nullable()->after('submitted_at');
            $table->timestamp('entrance_exam_scheduled_at')->nullable()->after('entrance_exam_score');
            $table->text('rejection_reason')->nullable()->after('notes');
            $table->timestamp('offer_letter_sent_at')->nullable()->after('reviewed_at');
        });

        if (Schema::hasColumn('admissions', 'student_id') === false) {
            Schema::table('admissions', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->default('other');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_comments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('is_internal')->default(true);
            $table->string('workflow_from')->nullable();
            $table->string('workflow_to')->nullable();
            $table->timestamps();
        });

        DB::table('admissions')->where('status', 'pending')->update(['status' => 'submitted', 'workflow_step' => 'submitted']);
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_comments');
        Schema::dropIfExists('admission_documents');
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn([
                'other_name', 'admission_number', 'workflow_step', 'submitted_at',
                'entrance_exam_score', 'entrance_exam_scheduled_at', 'rejection_reason', 'offer_letter_sent_at',
            ]);
        });
        Schema::dropIfExists('admission_class_configs');
        Schema::dropIfExists('admission_settings');
    }
};
