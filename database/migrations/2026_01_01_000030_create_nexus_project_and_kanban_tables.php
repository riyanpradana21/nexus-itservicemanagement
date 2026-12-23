<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('PLANNED')->index(); // PLANNED, ACTIVE, ON_HOLD, COMPLETED, CANCELLED
            $table->string('priority', 20)->default('MEDIUM'); // LOW, MEDIUM, HIGH, CRITICAL
            $table->date('start_date')->nullable();
            $table->date('target_completion_date')->nullable()->index();
            $table->date('actual_completion_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('member_role', 30)->default('TECHNICIAN'); // PIC, COORDINATOR, TECHNICIAN, OBSERVER
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('project_boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120)->default('Main Board');
            $table->boolean('is_default')->default(true);
            $table->timestamps();
        });

        Schema::create('project_board_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_board_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30); // BACKLOG, TO_DO, IN_PROGRESS, IN_REVIEW, DONE, BLOCKED
            $table->string('name', 60);
            $table->unsignedInteger('position')->default(0);
            $table->string('maps_to_ticket_status', 20)->nullable(); // IN_PROGRESS, IN_REVIEW, DONE
            $table->string('color', 30)->default('slate');
            $table->timestamps();

            $table->unique(['project_board_id', 'code']);
        });

        Schema::create('project_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_board_column_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('board_position')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->text('blocked_reason')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('added_at')->useCurrent();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'is_active']);
            $table->index(['ticket_id', 'is_active']);
        });

        Schema::create('project_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('activity_type', 40);
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['project_id', 'created_at']);
        });

        Schema::create('project_progress_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('total_tickets')->default(0);
            $table->unsignedInteger('completed_tickets')->default(0);
            $table->unsignedInteger('open_tickets')->default(0);
            $table->unsignedInteger('in_progress_tickets')->default(0);
            $table->unsignedInteger('in_review_tickets')->default(0);
            $table->unsignedInteger('blocked_tickets')->default(0);
            $table->unsignedInteger('overdue_tickets')->default(0);
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->text('summary')->nullable();
            $table->date('report_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_progress_reports');
        Schema::dropIfExists('project_activities');
        Schema::dropIfExists('project_tickets');
        Schema::dropIfExists('project_board_columns');
        Schema::dropIfExists('project_boards');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};
