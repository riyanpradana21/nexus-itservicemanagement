<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('timezone', 60)->default('Asia/Makassar');
            $table->json('work_days'); // [1,2,3,4,5] ISO weekday
            $table->string('work_start_time', 8)->default('08:00');
            $table->string('work_end_time', 8)->default('17:00');
            $table->json('holidays')->nullable(); // ["2026-01-01", ...]
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sla_calendar_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ticket_type', 30)->nullable(); // INCIDENT, SERVICE_REQUEST, or null for both
            $table->string('priority', 20)->index(); // LOW, MEDIUM, HIGH, CRITICAL
            $table->string('name', 120);
            $table->unsignedInteger('response_target_minutes');
            $table->unsignedInteger('resolution_target_minutes');
            $table->boolean('use_business_hours')->default(true);
            $table->json('pause_on_statuses')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'priority', 'is_active']);
        });

        Schema::create('ticket_sla_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('sla_policy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sla_calendar_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('response_target_minutes')->default(60);
            $table->unsignedInteger('resolution_target_minutes')->default(480);
            $table->timestamp('response_due_at')->nullable()->index();
            $table->timestamp('resolution_due_at')->nullable()->index();
            $table->unsignedInteger('first_response_elapsed_minutes')->nullable();
            $table->unsignedInteger('resolution_elapsed_minutes')->nullable();
            $table->unsignedInteger('first_response_business_minutes')->nullable();
            $table->unsignedInteger('resolution_business_minutes')->nullable();
            $table->boolean('response_met')->nullable();
            $table->boolean('resolution_met')->nullable();
            $table->string('sla_status', 20)->default('ON_TRACK')->index(); // ON_TRACK, AT_RISK, BREACHED, MET, PAUSED
            $table->unsignedInteger('paused_minutes')->default(0);
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('performance_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('entity_type', 40); // ORGANIZATION, TECHNICIAN, PIC, ADMIN, SLA
            $table->text('formula_description');
            $table->string('unit', 20)->default('PERCENT');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('performance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('entity_type', 40);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('period_type', 20); // DAY, WEEK, MONTH, YEAR, CUSTOM
            $table->date('period_start');
            $table->date('period_end');
            $table->json('metrics');
            $table->unsignedInteger('sample_size')->default(0);
            $table->timestamp('reconciled_at')->useCurrent();
            $table->timestamps();

            $table->index(['entity_type', 'period_start', 'period_end']);
        });

        Schema::create('customer_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('overall_rating');
            $table->unsignedTinyInteger('service_quality_rating');
            $table->unsignedTinyInteger('work_quality_rating');
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->boolean('is_valid')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'is_valid']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_type', 20)->default('USER'); // USER, REPORTER, SYSTEM
            $table->string('action', 80)->index();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('customer_ratings');
        Schema::dropIfExists('performance_snapshots');
        Schema::dropIfExists('performance_metrics');
        Schema::dropIfExists('ticket_sla_records');
        Schema::dropIfExists('sla_policies');
        Schema::dropIfExists('sla_calendars');
    }
};
