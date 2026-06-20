<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_study_groups', function (Blueprint $table) {
            $table->unsignedInteger('resources_count')->default(0)->after('members_count');
        });

        Schema::connection($this->connection)->create('portal_study_group_invitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('group_id')->constrained('portal_study_groups')->cascadeOnDelete();
            $table->foreignId('inviter_id')->constrained('portal_users')->cascadeOnDelete();
            $table->string('invitee_email');
            $table->foreignId('invitee_user_id')->nullable()->constrained('portal_users')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->string('status', 32)->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'status']);
            $table->index(['invitee_email', 'status']);
        });

        Schema::connection($this->connection)->create('portal_study_group_resources', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('group_id')->constrained('portal_study_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('resource_type', 32);
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'resource_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_study_group_resources');
        Schema::connection($this->connection)->dropIfExists('portal_study_group_invitations');

        Schema::connection($this->connection)->table('portal_study_groups', function (Blueprint $table) {
            $table->dropColumn('resources_count');
        });
    }
};
