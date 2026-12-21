<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cuti (docs/07 §3 "Cuti, izin, lembur, dinas"). Satuan hari = hari kerja (FR-LV-04).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('annual_quota')->nullable(); // null = tidak berbasis kuota tahunan
            $table->boolean('deducts_balance')->default(false);
            $table->unsignedSmallInteger('requires_attachment_after_days')->nullable(); // null = tidak wajib
            $table->boolean('is_paid')->default(true);
            $table->unsignedSmallInteger('max_days_per_request')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->smallInteger('year');
            $table->unsignedSmallInteger('entitled')->default(0);
            $table->unsignedSmallInteger('carried_over')->default(0);
            $table->unsignedSmallInteger('used')->default(0);
            $table->unsignedSmallInteger('reserved')->default(0);
            $table->date('expires_at')->nullable();
            $table->timestampsTz();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
            $table->index('leave_type_id');
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestampsTz();
            $table->index(['employee_id', 'start_date']);
            $table->index('leave_type_id');
            $table->index('status');
        });

        DB::statement('ALTER TABLE leave_balances ADD CONSTRAINT leave_balances_within_entitlement CHECK (used + reserved <= entitled + carried_over)');
        DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT leave_requests_dates_check CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT leave_requests_days_check CHECK (days > 0)');
        DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT leave_requests_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
