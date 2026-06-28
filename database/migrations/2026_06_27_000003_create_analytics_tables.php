<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Notifications
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('title_mr')->nullable();
            $table->text('body')->nullable();
            $table->text('body_mr')->nullable();
            $table->string('type', 50)->default('general'); // status_update, notice, alert, reminder
            $table->json('data')->nullable(); // complaint_id, action, etc.
            $table->boolean('is_broadcast')->default(false);
            $table->string('channel', 50)->default('push'); // push, sms, email
            $table->boolean('is_sent')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
            $table->index(['is_broadcast', 'created_at']);
        });

        // Analytics Daily
        Schema::create('analytics_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('ward_no', 10)->nullable();
            $table->unsignedInteger('total_complaints')->default(0);
            $table->unsignedInteger('pending')->default(0);
            $table->unsignedInteger('assigned')->default(0);
            $table->unsignedInteger('in_progress')->default(0);
            $table->unsignedInteger('resolved')->default(0);
            $table->unsignedInteger('closed')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->unsignedInteger('new_users')->default(0);
            $table->decimal('avg_resolution_hours', 8, 2)->default(0);
            $table->decimal('resolution_rate', 5, 2)->default(0);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->json('category_breakdown')->nullable();
            $table->timestamps();
            $table->unique(['date', 'division_id', 'ward_no']);
            $table->index(['date', 'division_id']);
        });

        // Analytics Weekly
        Schema::create('analytics_weekly', function (Blueprint $table) {
            $table->id();
            $table->year('year');
            $table->unsignedTinyInteger('week');
            $table->date('week_start');
            $table->date('week_end');
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->unsignedInteger('total_complaints')->default(0);
            $table->unsignedInteger('pending')->default(0);
            $table->unsignedInteger('in_progress')->default(0);
            $table->unsignedInteger('resolved')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->decimal('avg_resolution_hours', 8, 2)->default(0);
            $table->decimal('resolution_rate', 5, 2)->default(0);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->json('top_categories')->nullable();
            $table->json('ward_breakdown')->nullable();
            $table->timestamps();
            $table->unique(['year', 'week', 'division_id']);
        });

        // Analytics Monthly
        Schema::create('analytics_monthly', function (Blueprint $table) {
            $table->id();
            $table->year('year');
            $table->unsignedTinyInteger('month');
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->unsignedInteger('total_complaints')->default(0);
            $table->unsignedInteger('pending')->default(0);
            $table->unsignedInteger('in_progress')->default(0);
            $table->unsignedInteger('resolved')->default(0);
            $table->unsignedInteger('rejected')->default(0);
            $table->unsignedInteger('new_users')->default(0);
            $table->decimal('avg_resolution_hours', 8, 2)->default(0);
            $table->decimal('resolution_rate', 5, 2)->default(0);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->json('daily_breakdown')->nullable();
            $table->json('category_breakdown')->nullable();
            $table->json('ward_breakdown')->nullable();
            $table->timestamps();
            $table->unique(['year', 'month', 'division_id']);
        });

        // Reports
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('type', ['daily', 'weekly', 'monthly', 'custom', 'complaints', 'analytics', 'employees'])->default('custom');
            $table->json('filters')->nullable();
            $table->enum('format', ['pdf', 'excel', 'csv'])->default('pdf');
            $table->string('file_path')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['generated_by', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        // Settings
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string'); // string, boolean, integer, json, file
            $table->string('group', 50)->default('general');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->index(['group', 'is_public']);
        });

        // Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->string('method', 10)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['model_type', 'model_id']);
            $table->index('created_at');
        });

        // Cache table
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });

        // Sessions
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // Jobs
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        // Personal access tokens (Sanctum)
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('analytics_monthly');
        Schema::dropIfExists('analytics_weekly');
        Schema::dropIfExists('analytics_daily');
        Schema::dropIfExists('app_notifications');
    }
};
