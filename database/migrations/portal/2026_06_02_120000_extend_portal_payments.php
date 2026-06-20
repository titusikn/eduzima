<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_exam_categories', function (Blueprint $table) {
            $table->decimal('access_fee', 12, 2)->default(0)->after('description');
            $table->foreignId('product_id')->nullable()->after('access_fee')->constrained('portal_products')->nullOnDelete();
        });

        Schema::connection($this->connection)->table('portal_payments', function (Blueprint $table) {
            $table->foreignId('exam_category_id')->nullable()->after('plan_id')->constrained('portal_exam_categories')->nullOnDelete();
            $table->foreignId('entitlement_id')->nullable()->after('exam_category_id')->constrained('portal_entitlements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_payments', function (Blueprint $table) {
            $table->dropForeign(['exam_category_id']);
            $table->dropForeign(['entitlement_id']);
            $table->dropColumn(['exam_category_id', 'entitlement_id']);
        });

        Schema::connection($this->connection)->table('portal_exam_categories', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['access_fee', 'product_id']);
        });
    }
};
