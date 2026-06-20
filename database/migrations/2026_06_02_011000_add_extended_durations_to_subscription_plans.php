<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->decimal('price_6_months', 10, 2)->nullable()->after('price_monthly');
            $table->decimal('price_2_years', 10, 2)->nullable()->after('price_yearly');
            $table->decimal('price_5_years', 10, 2)->nullable()->after('price_2_years');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['price_6_months', 'price_2_years', 'price_5_years']);
        });
    }
};

