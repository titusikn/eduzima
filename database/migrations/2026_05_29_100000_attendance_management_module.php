<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('label')->nullable();
            $table->date('date');
            $table->timestamp('expires_at');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('scan_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('device_uid')->unique();
            $table->string('device_type')->default('fingerprint');
            $table->string('location')->nullable();
            $table->string('api_secret')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::table('attendance', function (Blueprint $table) {
            $table->string('method')->default('manual')->after('status');
            $table->timestamp('check_in_at')->nullable()->after('method');
            $table->foreignId('qr_session_id')->nullable()->after('check_in_at')->constrained('attendance_qr_sessions')->nullOnDelete();
            $table->foreignId('biometric_device_id')->nullable()->after('qr_session_id')->constrained('biometric_devices')->nullOnDelete();
            $table->string('biometric_external_id')->nullable()->after('biometric_device_id');
            $table->timestamp('parent_alert_sent_at')->nullable()->after('marked_by');
        });

        Schema::create('teacher_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('present');
            $table->string('method')->default('manual');
            $table->timestamp('check_in_at')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('biometric_device_id')->nullable()->constrained('biometric_devices')->nullOnDelete();
            $table->string('biometric_external_id')->nullable();
            $table->timestamps();

            $table->unique(['teacher_id', 'date']);
        });

        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('alert_on_absent')->default(true);
            $table->boolean('alert_on_late')->default(true);
            $table->boolean('alert_on_excused')->default(false);
            $table->boolean('biometric_enabled')->default(false);
            $table->unsignedSmallInteger('qr_session_hours')->default(8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
        Schema::dropIfExists('teacher_attendance_logs');
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropForeign(['qr_session_id']);
            $table->dropForeign(['biometric_device_id']);
            $table->dropColumn([
                'method', 'check_in_at', 'qr_session_id', 'biometric_device_id',
                'biometric_external_id', 'parent_alert_sent_at',
            ]);
        });
        Schema::dropIfExists('biometric_devices');
        Schema::dropIfExists('attendance_qr_sessions');
    }
};
