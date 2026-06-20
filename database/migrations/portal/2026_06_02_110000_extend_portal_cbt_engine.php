<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_exam_categories', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection($this->connection)->table('portal_exam_subjects', function (Blueprint $table) {
            $table->string('exam_type', 32)->nullable()->change();
        });

        Schema::connection($this->connection)->table('portal_exam_packs', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('uuid')->constrained('portal_exam_categories')->nullOnDelete();
            $table->text('instructions')->nullable()->after('description');
            $table->timestamp('starts_at')->nullable()->after('institution');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->unsignedInteger('questions_to_serve')->nullable()->after('duration_minutes');
            $table->unsignedSmallInteger('max_attempts')->default(1)->after('requires_entitlement');
            $table->unsignedInteger('retake_period_hours')->default(0)->after('max_attempts');
            $table->unsignedSmallInteger('pass_mark')->default(50)->after('retake_period_hours');
            $table->unsignedSmallInteger('warning_limit')->default(3)->after('pass_mark');
            $table->boolean('auto_submit_on_warnings')->default(true)->after('warning_limit');
            $table->boolean('require_fullscreen')->default(true)->after('auto_submit_on_warnings');
            $table->boolean('shuffle_questions')->default(true)->after('require_fullscreen');
            $table->boolean('shuffle_options')->default(true)->after('shuffle_questions');
        });

        Schema::connection($this->connection)->table('portal_questions', function (Blueprint $table) {
            $table->foreignId('subject_id')->nullable()->after('pack_id')->constrained('portal_exam_subjects')->nullOnDelete();
            $table->foreignId('pack_id')->nullable()->change();
            $table->string('question_type', 32)->default('text')->after('sort_order');
            $table->string('difficulty', 16)->default('medium')->after('question_type');
        });

        Schema::connection($this->connection)->table('portal_exam_attempts', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('started_at');
            $table->json('question_ids')->nullable()->after('status');
            $table->json('option_orders')->nullable()->after('question_ids');
            $table->unsignedSmallInteger('warning_count')->default(0)->after('time_spent_seconds');
            $table->boolean('passed')->default(false)->after('percentage');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'question_ids', 'option_orders', 'warning_count', 'passed']);
        });

        Schema::connection($this->connection)->table('portal_questions', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropColumn(['subject_id', 'question_type', 'difficulty']);
        });

        Schema::connection($this->connection)->table('portal_exam_packs', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn([
                'category_id', 'instructions', 'starts_at', 'ends_at', 'questions_to_serve',
                'max_attempts', 'retake_period_hours', 'pass_mark', 'warning_limit',
                'auto_submit_on_warnings', 'require_fullscreen', 'shuffle_questions', 'shuffle_options',
            ]);
        });

        Schema::connection($this->connection)->dropIfExists('portal_exam_categories');
    }
};
