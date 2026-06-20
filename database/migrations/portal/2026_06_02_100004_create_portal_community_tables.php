<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->create('portal_community_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->string('category', 64)->default('general');
            $table->string('title');
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'created_at']);
        });

        Schema::connection($this->connection)->create('portal_community_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('portal_community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('portal_community_comments')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection($this->connection)->create('portal_study_groups', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('owner_id')->constrained('portal_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('exam_focus', 64)->nullable();
            $table->string('visibility', 32)->default('public');
            $table->unsignedInteger('members_count')->default(1);
            $table->unsignedInteger('max_members')->default(50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection($this->connection)->create('portal_study_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('portal_study_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->string('role', 32)->default('member');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_study_group_members');
        Schema::connection($this->connection)->dropIfExists('portal_study_groups');
        Schema::connection($this->connection)->dropIfExists('portal_community_comments');
        Schema::connection($this->connection)->dropIfExists('portal_community_posts');
    }
};
