<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_universities', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('code', 16)->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_faculties', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('university_id')->constrained('portal_universities')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['university_id', 'slug']);
        });

        Schema::connection($this->connection)->create('portal_departments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('faculty_id')->constrained('portal_faculties')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['faculty_id', 'slug']);
        });

        Schema::connection($this->connection)->table('portal_exam_packs', function (Blueprint $table) {
            $table->foreignId('university_id')->nullable()->after('category_id')->constrained('portal_universities')->nullOnDelete();
            $table->foreignId('faculty_id')->nullable()->after('university_id')->constrained('portal_faculties')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('faculty_id')->constrained('portal_departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_exam_packs', function (Blueprint $table) {
            $table->dropForeign(['university_id']);
            $table->dropForeign(['faculty_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn(['university_id', 'faculty_id', 'department_id']);
        });

        Schema::connection($this->connection)->dropIfExists('portal_departments');
        Schema::connection($this->connection)->dropIfExists('portal_faculties');
        Schema::connection($this->connection)->dropIfExists('portal_universities');
    }
};
