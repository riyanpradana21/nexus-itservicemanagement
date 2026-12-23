<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_service_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique(); // INCIDENT, SERVICE_REQUEST
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_service_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 40);
            $table->text('description')->nullable();
            $table->string('default_priority', 20)->default('MEDIUM');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->string('tracking_token_hash', 64)->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ticket_service_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('ticket_category_id')->nullable()->constrained()->nullOnDelete();

            $table->string('type', 30)->index(); // INCIDENT, SERVICE_REQUEST
            $table->string('priority', 20)->default('MEDIUM')->index(); // LOW, MEDIUM, HIGH, CRITICAL
            $table->string('status', 20)->default('OPEN')->index(); // OPEN, IN_PROGRESS, IN_REVIEW, DONE

            $table->string('reporter_name', 120);
            $table->string('reporter_phone', 50);
            $table->string('reporter_email')->nullable();
            $table->foreignId('reporter_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title', 200);
            $table->text('description');
            $table->string('location', 255);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->foreignId('current_pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('current_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_for_review_at')->nullable();
            $table->timestamp('review_deadline_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->string('completion_source', 40)->nullable(); // MANUAL_REPORTER, MANUAL_ADMIN, AUTOMATIC_TIMEOUT
            $table->timestamp('due_at')->nullable()->index();

            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->text('work_instructions')->nullable();
            $table->text('completion_notes')->nullable();
            $table->unsignedInteger('reopen_count')->default(0);
            $table->timestamp('last_reopened_at')->nullable();
            $table->unsignedInteger('objection_count')->default(0);
            $table->boolean('has_active_objection')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'priority']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['status', 'review_deadline_at']);
            $table->index(['current_technician_id', 'status']);
            $table->index(['current_pic_id', 'status']);
        });

        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('previous_pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('previous_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->boolean('is_current')->default(true)->index();
            $table->timestamps();

            $table->index(['ticket_id', 'is_current']);
            $table->index(['technician_id', 'assigned_at']);
            $table->index(['pic_id', 'assigned_at']);
        });

        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20)->default('SYSTEM'); // USER, REPORTER, SYSTEM
            $table->string('actor_name', 120)->nullable();
            $table->string('source', 40)->nullable(); // SUBMISSION, VERIFICATION, REJECTION, ASSIGNMENT, PROGRESS, REVIEW, APPROVAL, OBJECTION, AUTOMATIC_TIMEOUT, KANBAN
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name', 120);
            $table->string('author_role', 30)->default('STAFF'); // REPORTER, STAFF, SYSTEM
            $table->string('visibility', 20)->default('PUBLIC'); // PUBLIC, INTERNAL
            $table->text('body');
            $table->timestamps();

            $table->index(['ticket_id', 'visibility']);
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploader_name', 120);
            $table->string('stage', 20)->default('INITIAL'); // INITIAL, BEFORE, DURING, AFTER, OTHER
            $table->string('visibility', 20)->default('PUBLIC'); // PUBLIC, INTERNAL
            $table->string('disk', 40)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();

            $table->index(['ticket_id', 'visibility']);
            $table->index(['ticket_id', 'stage']);
        });

        Schema::create('ticket_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('actor_type', 20); // REPORTER, ADMIN, TECHNICIAN, SYSTEM
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30); // SUBMIT_REVIEW, APPROVE, OBJECT, AUTO_COMPLETE
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();

            $table->index(['ticket_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_reviews');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_comments');
        Schema::dropIfExists('ticket_status_histories');
        Schema::dropIfExists('ticket_assignments');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_categories');
        Schema::dropIfExists('ticket_service_types');
    }
};
