<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_community_posts', function (Blueprint $table) {
            $table->unsignedInteger('likes_count')->default(0)->after('comments_count');
            $table->unsignedInteger('shares_count')->default(0)->after('likes_count');
            $table->unsignedInteger('reports_count')->default(0)->after('shares_count');
        });

        Schema::connection($this->connection)->table('portal_community_comments', function (Blueprint $table) {
            $table->unsignedInteger('likes_count')->default(0)->after('body');
            $table->unsignedInteger('replies_count')->default(0)->after('likes_count');
        });

        Schema::connection($this->connection)->table('portal_users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->text('suspension_reason')->nullable()->after('suspended_at');
        });

        Schema::connection($this->connection)->create('portal_community_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->morphs('likeable');
            $table->timestamps();

            $table->unique(['user_id', 'likeable_type', 'likeable_id']);
        });

        Schema::connection($this->connection)->create('portal_community_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('portal_community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['post_id', 'user_id']);
        });

        Schema::connection($this->connection)->create('portal_community_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('reporter_id')->constrained('portal_users')->cascadeOnDelete();
            $table->morphs('reportable');
            $table->string('reason', 64);
            $table->text('details')->nullable();
            $table->string('status', 32)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('portal_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::connection($this->connection)->create('portal_community_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('portal_users')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('portal_users')->nullOnDelete();
            $table->string('type', 64);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('portal_community_notifications');
        Schema::connection($this->connection)->dropIfExists('portal_community_reports');
        Schema::connection($this->connection)->dropIfExists('portal_community_shares');
        Schema::connection($this->connection)->dropIfExists('portal_community_likes');

        Schema::connection($this->connection)->table('portal_users', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });

        Schema::connection($this->connection)->table('portal_community_comments', function (Blueprint $table) {
            $table->dropColumn(['likes_count', 'replies_count']);
        });

        Schema::connection($this->connection)->table('portal_community_posts', function (Blueprint $table) {
            $table->dropColumn(['likes_count', 'shares_count', 'reports_count']);
        });
    }
};
