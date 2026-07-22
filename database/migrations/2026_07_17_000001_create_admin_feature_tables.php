<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wards
        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_mr')->nullable();
            $table->string('ward_no', 10)->unique();
            $table->string('zone')->nullable();
            $table->unsignedInteger('population')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Escalation rules
        Schema::create('escalation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->nullable();
            $table->unsignedInteger('sla_breach_hours');
            $table->string('escalate_to_role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // CEO meeting slots
        Schema::create('ceo_meeting_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['open', 'booked', 'cancelled'])->default('open');
            $table->timestamps();
            $table->unique(['date', 'start_time']);
        });

        // CEO meeting bookings
        Schema::create('ceo_meeting_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained('ceo_meeting_slots')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('complaint_id')->nullable()->constrained('complaints')->nullOnDelete();
            $table->text('purpose');
            $table->enum('status', ['confirmed', 'cancelled', 'completed'])->default('confirmed');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Complaints: progress percent
        Schema::table('complaints', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress_percent')->default(0)->after('media_paths');
        });

        // Complaint attachments: stage, geo, capture time, AI verdict
        Schema::table('complaint_attachments', function (Blueprint $table) {
            $table->enum('stage', ['general', 'before', 'after'])->default('general')->after('uploaded_by');
            $table->decimal('latitude', 10, 8)->nullable()->after('stage');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->timestamp('captured_at')->nullable()->after('longitude');
            $table->enum('ai_verdict', ['pending', 'authentic', 'suspicious', 'fake'])->default('pending')->after('captured_at');
            $table->decimal('ai_confidence', 5, 2)->nullable()->after('ai_verdict');
            $table->json('ai_raw_response')->nullable()->after('ai_confidence');
        });

        // Complaint timelines: widen actor_type enum
        DB::statement("ALTER TABLE complaint_timelines MODIFY COLUMN actor_type ENUM('system','citizen','employee','admin','field_officer','ward_officer','department_head','chief_officer','mayor') NOT NULL DEFAULT 'system'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE complaint_timelines MODIFY COLUMN actor_type ENUM('system','citizen','employee','admin') NOT NULL DEFAULT 'system'");

        Schema::table('complaint_attachments', function (Blueprint $table) {
            $table->dropColumn(['stage', 'latitude', 'longitude', 'captured_at', 'ai_verdict', 'ai_confidence', 'ai_raw_response']);
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn('progress_percent');
        });

        Schema::dropIfExists('ceo_meeting_bookings');
        Schema::dropIfExists('ceo_meeting_slots');
        Schema::dropIfExists('escalation_rules');
        Schema::dropIfExists('wards');
    }
};
