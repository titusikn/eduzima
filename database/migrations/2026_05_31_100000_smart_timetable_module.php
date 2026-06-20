<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('building')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('school_timetable_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('days')->nullable();
            $table->unsignedTinyInteger('periods_per_day')->default(6);
            $table->time('day_start_time')->default('08:00');
            $table->unsignedSmallInteger('period_minutes')->default(45);
            $table->unsignedSmallInteger('break_after_period')->nullable();
            $table->unsignedSmallInteger('break_minutes')->default(15);
            $table->timestamps();
        });

        Schema::create('teacher_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->string('day_of_week', 10);
            $table->unsignedTinyInteger('period');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->unique(['teacher_id', 'day_of_week', 'period']);
        });

        Schema::table('section_subject', function (Blueprint $table) {
            $table->unsignedTinyInteger('weekly_periods')->default(3)->after('teacher_id');
        });

        Schema::table('timetables', function (Blueprint $table) {
            $table->foreignId('classroom_id')->nullable()->after('room')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classroom_id');
        });

        Schema::table('section_subject', function (Blueprint $table) {
            $table->dropColumn('weekly_periods');
        });

        Schema::dropIfExists('teacher_availabilities');
        Schema::dropIfExists('school_timetable_settings');
        Schema::dropIfExists('classrooms');
    }
};
