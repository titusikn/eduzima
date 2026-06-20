<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('exam_type', 32);
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_exam_packs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('subject_id')->nullable()->constrained('portal_exam_subjects')->nullOnDelete();
            $table->string('exam_type', 32);
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('institution')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('question_count')->default(0);
            $table->unsignedInteger('total_marks')->default(0);
            $table->boolean('is_published')->default(false);
            $table->boolean('requires_entitlement')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_questions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pack_id')->constrained('portal_exam_packs')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('body');
            $table->text('explanation')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('marks')->default(1);
            $table->timestamps();

            $table->index(['pack_id', 'sort_order']);
        });

        Schema::connection($this->connection)->create('portal_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('portal_questions')->cascadeOnDelete();
            $table->string('label', 8);
            $table->text('body');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->foreignId('pack_id')->constrained('portal_exam_packs')->cascadeOnDelete();
            $table->string('status', 32)->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('max_score')->default(0);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'pack_id']);
        });

        Schema::connection($this->connection)->create('portal_exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('portal_exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('portal_questions')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('portal_question_options')->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('marks_awarded')->default(0);
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_exam_answers');
        Schema::connection($this->connection)->dropIfExists('portal_exam_attempts');
        Schema::connection($this->connection)->dropIfExists('portal_question_options');
        Schema::connection($this->connection)->dropIfExists('portal_questions');
        Schema::connection($this->connection)->dropIfExists('portal_exam_packs');
        Schema::connection($this->connection)->dropIfExists('portal_exam_subjects');
    }
};
