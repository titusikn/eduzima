<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->json('limits')->nullable();
            $table->json('features')->nullable();
            $table->boolean('allows_dedicated_database')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('trial_ends_at')
                ->constrained('subscription_plans')->nullOnDelete();
            $table->string('database_strategy')->default('shared')->after('subscription_plan_id');
            $table->string('database_connection')->nullable()->after('database_strategy');
            $table->timestamp('onboarded_at')->nullable()->after('database_connection');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('school_id')
                ->constrained('subscription_plans')->nullOnDelete();
            $table->string('billing_cycle')->default('monthly')->after('plan');
            $table->timestamp('trial_ends_at')->nullable()->after('ends_at');
            $table->timestamp('canceled_at')->nullable()->after('trial_ends_at');
        });

        Schema::create('tenant_usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('metric');
            $table->unsignedInteger('value')->default(0);
            $table->date('period_date');
            $table->timestamps();

            $table->unique(['school_id', 'metric', 'period_date']);
        });

        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('status')->default('pending');
            $table->string('description')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_invoices');
        Schema::dropIfExists('tenant_usage_snapshots');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropColumn(['billing_cycle', 'trial_ends_at', 'canceled_at']);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropColumn(['database_strategy', 'database_connection', 'onboarded_at']);
        });

        Schema::dropIfExists('subscription_plans');
    }
};
