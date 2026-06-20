<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_communication_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('metric'); // emails_per_month, sms_per_month
            $table->string('period', 7); // YYYY-MM
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'metric', 'period']);
            $table->index(['school_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_communication_usage');
    }
};
