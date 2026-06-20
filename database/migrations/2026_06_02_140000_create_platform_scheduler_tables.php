<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_scheduled_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category', 32)->default('maintenance');
            $table->string('command');
            $table->string('schedule_type', 32);
            $table->string('schedule_time', 8)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_run_status', 16)->nullable();
            $table->text('last_run_message')->nullable();
            $table->unsignedInteger('last_duration_ms')->nullable();
            $table->unsignedBigInteger('run_count')->default(0);
            $table->unsignedBigInteger('success_count')->default(0);
            $table->unsignedBigInteger('failure_count')->default(0);
            $table->unsignedBigInteger('skipped_count')->default(0);
            $table->timestamps();
        });

        Schema::create('platform_scheduled_job_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_scheduled_job_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16);
            $table->text('message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('stats')->nullable();
            $table->boolean('manual')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_scheduled_job_runs');
        Schema::dropIfExists('platform_scheduled_jobs');
        Schema::dropIfExists('platform_settings');
    }
};
