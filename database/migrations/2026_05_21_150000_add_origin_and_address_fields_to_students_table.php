<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('country')->default('Nigeria')->after('nationality');
            $table->string('state_of_origin')->nullable()->after('country');
            $table->string('lga_of_origin')->nullable()->after('state_of_origin');
            $table->text('current_address')->nullable()->after('address');
            $table->text('home_address')->nullable()->after('current_address');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['country', 'state_of_origin', 'lga_of_origin', 'current_address', 'home_address']);
        });
    }
};
