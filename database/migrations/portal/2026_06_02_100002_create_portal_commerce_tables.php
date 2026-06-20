<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 64)->unique();
            $table->string('type', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('product_id')->constrained('portal_products')->cascadeOnDelete();
            $table->string('name');
            $table->string('billing_cycle', 32)->default('one_time');
            $table->decimal('price', 12, 2)->default(0);
            $table->string('currency', 3)->default('NGN');
            $table->unsignedInteger('duration_days')->nullable();
            $table->unsignedInteger('attempt_limit')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('portal_entitlements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('portal_products')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('portal_plans')->nullOnDelete();
            $table->string('status', 32)->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('attempts_used')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'product_id', 'status']);
        });

        Schema::connection($this->connection)->create('portal_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('portal_plans')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('gateway', 32);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 32)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_payments');
        Schema::connection($this->connection)->dropIfExists('portal_entitlements');
        Schema::connection($this->connection)->dropIfExists('portal_plans');
        Schema::connection($this->connection)->dropIfExists('portal_products');
    }
};
