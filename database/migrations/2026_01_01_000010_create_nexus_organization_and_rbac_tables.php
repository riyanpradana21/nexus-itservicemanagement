<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->string('type', 40)->index(); // ENTERPRISE, GOVERNMENT, PROVINCIAL_GOVERNMENT, REGENCY_CITY_GOVERNMENT, DISTRICT, VILLAGE, SCHOOL, UNIVERSITY, OTHER_INSTITUTION
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('status', 20)->default('ACTIVE')->index(); // ACTIVE, INACTIVE, SUSPENDED
            $table->string('timezone', 60)->default('Asia/Makassar');
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('organization_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('organization_units')->nullOnDelete();
            $table->string('name');
            $table->string('code', 40);
            $table->string('unit_type', 30)->default('DEPARTMENT'); // DEPARTMENT, DIVISION, UNIT, BRANCH, WORK_TEAM
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'unit_type']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 50)->nullable()->after('email');
            $table->string('job_title', 120)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('job_title')->index();
            $table->foreignId('default_organization_id')->nullable()->after('is_active')->constrained('organizations')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable()->after('default_organization_id');
        });

        Schema::create('organization_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->index(['user_id', 'is_primary']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 60)->unique();
            $table->string('description')->nullable();
            $table->string('scope', 20)->default('ORGANIZATION'); // GLOBAL, ORGANIZATION
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 80)->unique();
            $table->string('module', 40)->index();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'organization_id']);
            $table->index(['role_id', 'organization_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('organization_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_organization_id');
            $table->dropColumn(['phone', 'job_title', 'is_active', 'last_login_at']);
        });
        Schema::dropIfExists('organization_units');
        Schema::dropIfExists('organizations');
    }
};
