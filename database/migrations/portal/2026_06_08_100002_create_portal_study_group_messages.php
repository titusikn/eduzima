<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_study_group_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('group_id')->constrained('portal_study_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->json('attachment')->nullable();
            $table->bigInteger('client_ts')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_study_group_messages');
    }
};
