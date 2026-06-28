<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Complaint Categories
        Schema::create('complaint_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->cascadeOnDelete();
            $table->string('name');
            $table->string('name_mr');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('default_priority')->default(2); // 1=low, 2=medium, 3=high
            $table->integer('sla_hours')->default(48); // service-level agreement
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['division_id', 'is_active']);
        });

        // Complaints
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_no', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('division_id')->constrained('divisions');
            $table->foreignId('category_id')->constrained('complaint_categories');
            $table->foreignId('assigned_to')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('description');
            $table->text('description_en')->nullable();
            $table->string('location');
            $table->string('ward_no', 10)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->enum('status', ['pending', 'assigned', 'in_progress', 'resolved', 'closed', 'rejected'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->json('media_paths')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->integer('rating')->nullable(); // 1-5 citizen rating
            $table->text('feedback')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'created_at']);
            $table->index(['division_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['ward_no', 'status']);
        });

        // Complaint Timelines
        Schema::create('complaint_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('title_mr')->nullable();
            $table->text('description')->nullable();
            $table->text('description_mr')->nullable();
            $table->enum('status', ['pending', 'assigned', 'in_progress', 'resolved', 'closed', 'rejected'])->nullable();
            $table->json('media_paths')->nullable();
            $table->enum('actor_type', ['system', 'citizen', 'employee', 'admin'])->default('system');
            $table->timestamps();
            $table->index(['complaint_id', 'created_at']);
        });

        // Complaint Attachments
        Schema::create('complaint_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type', 50);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_attachments');
        Schema::dropIfExists('complaint_timelines');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('complaint_categories');
    }
};
