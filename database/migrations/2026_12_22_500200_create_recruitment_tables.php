<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rekrutmen (M11) — docs/07 §3: requisition → posting → kandidat/lamaran → onboarding.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_requisitions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index('status');
        });

        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('requisition_id')->nullable()->constrained('job_requisitions')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->boolean('is_public')->default(false);
            $table->date('open_date');
            $table->date('close_date')->nullable();
            $table->timestampsTz();
            $table->index(['is_public', 'open_date', 'close_date']);
        });

        // Data pribadi kandidat: dihapus/anonimisasi setelah retention_until (UU PDP, FR-REC-05).
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('cv_path')->nullable();
            $table->timestampTz('consent_at');
            $table->date('retention_until')->nullable();
            $table->timestampsTz();
            $table->index('email');
            $table->index('retention_until');
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('posting_id')->constrained('job_postings')->restrictOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 20)->default('SCREENING');
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->unique(['posting_id', 'candidate_id']);
            $table->index('candidate_id');
            $table->index(['stage', 'status']);
        });

        Schema::create('onboarding_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestampTz('done_at')->nullable();
            $table->timestampsTz();
            $table->index('employee_id');
            $table->index('assignee_id');
        });

        DB::statement("ALTER TABLE job_requisitions ADD CONSTRAINT job_requisitions_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','CLOSED'))");
        DB::statement('ALTER TABLE job_requisitions ADD CONSTRAINT job_requisitions_quantity_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE job_postings ADD CONSTRAINT job_postings_dates_check CHECK (close_date IS NULL OR close_date >= open_date)');
        DB::statement("ALTER TABLE applications ADD CONSTRAINT applications_stage_check CHECK (stage IN ('SCREENING','TEST','INTERVIEW','MEDICAL','OFFERING'))");
        DB::statement("ALTER TABLE applications ADD CONSTRAINT applications_status_check CHECK (status IN ('ACTIVE','HIRED','REJECTED','WITHDRAWN'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_tasks');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('job_postings');
        Schema::dropIfExists('job_requisitions');
    }
};
