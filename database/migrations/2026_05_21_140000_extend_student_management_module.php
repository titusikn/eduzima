<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('passport_photo')->nullable()->after('address');
            $table->string('nationality')->nullable()->after('passport_photo');
            $table->string('religion')->nullable()->after('nationality');
            $table->text('allergies')->nullable()->after('blood_group');
            $table->text('medical_conditions')->nullable()->after('allergies');
            $table->text('medical_notes')->nullable()->after('medical_conditions');
            $table->string('previous_school')->nullable()->after('medical_notes');
            $table->string('registration_source')->default('admin')->after('status');
            $table->foreignId('admission_id')->nullable()->after('parent_id')->constrained()->nullOnDelete();
            $table->timestamp('suspended_at')->nullable()->after('admission_date');
            $table->timestamp('graduated_at')->nullable()->after('suspended_at');
            $table->timestamp('archived_at')->nullable()->after('graduated_at');
            $table->text('transfer_notes')->nullable()->after('archived_at');
            $table->foreignId('transferred_to_school_id')->nullable()->after('transfer_notes')
                ->constrained('schools')->nullOnDelete();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unique(['school_id', 'admission_number']);
        });

        Schema::table('admissions', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('reviewed_at')->constrained()->nullOnDelete();
        });

        Schema::create('student_emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->default('other');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('to_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('promotion_type')->default('promotion');
            $table->text('notes')->nullable();
            $table->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('effective_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_emergency_contacts');

        Schema::table('admissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'admission_number']);
            $table->dropConstrainedForeignId('transferred_to_school_id');
            $table->dropConstrainedForeignId('admission_id');
            $table->dropColumn([
                'passport_photo', 'nationality', 'religion', 'allergies',
                'medical_conditions', 'medical_notes', 'previous_school',
                'registration_source', 'suspended_at', 'graduated_at',
                'archived_at', 'transfer_notes',
            ]);
        });
    }
};
