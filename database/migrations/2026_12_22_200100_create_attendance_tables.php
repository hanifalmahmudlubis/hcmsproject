<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Absensi (docs/07 §3 "Absensi"). work_locations & work_schedules ada di migration kernel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->string('type', 20);
            $table->timestampsTz();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_location_id')->nullable()->constrained()->nullOnDelete(); // ERD docs/07 §2
            $table->date('date'); // tanggal menurut timezone lokasi kerja (rules/attendance.md)
            $table->timestampTz('check_in_at')->nullable();
            $table->timestampTz('check_out_at')->nullable();
            $table->decimal('check_in_lat', 9, 6)->nullable();
            $table->decimal('check_in_lng', 9, 6)->nullable();
            $table->decimal('check_in_accuracy', 8, 2)->nullable(); // meter
            $table->unsignedInteger('check_in_distance_m')->nullable();
            $table->decimal('check_out_lat', 9, 6)->nullable();
            $table->decimal('check_out_lng', 9, 6)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->unsignedInteger('check_out_distance_m')->nullable();
            $table->string('location_status', 20)->nullable();
            $table->string('check_in_photo_path')->nullable();
            $table->string('check_out_photo_path')->nullable();
            $table->string('status', 20)->nullable(); // dihitung ulang oleh job harian
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->text('notes')->nullable();
            $table->string('source', 10)->default('WEB');
            $table->timestampsTz();
            $table->unique(['employee_id', 'date']);
            $table->index(['date', 'status']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->restrictOnDelete(); // null = lupa absen total
            $table->date('date');
            $table->timestampTz('requested_in')->nullable();
            $table->timestampTz('requested_out')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('PENDING');
            $table->timestampsTz();
            $table->index(['employee_id', 'date']);
            $table->index('attendance_id');
        });

        DB::statement("ALTER TABLE holidays ADD CONSTRAINT holidays_type_check CHECK (type IN ('NATIONAL','COLLECTIVE_LEAVE','COMPANY'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_location_status_check CHECK (location_status IS NULL OR location_status IN ('INSIDE_AREA','OUTSIDE_AREA','LOW_ACCURACY'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_status_check CHECK (status IS NULL OR status IN ('HADIR','TELAT','PULANG_CEPAT','ALPHA','CUTI','IZIN','SAKIT','DINAS','LIBUR'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_source_check CHECK (source IN ('WEB','API','MACHINE'))");
        DB::statement('ALTER TABLE attendances ADD CONSTRAINT attendances_checkout_after_checkin CHECK (check_out_at IS NULL OR check_in_at IS NULL OR check_out_at >= check_in_at)');
        DB::statement("ALTER TABLE attendance_corrections ADD CONSTRAINT attendance_corrections_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING'))");
        DB::statement('ALTER TABLE attendance_corrections ADD CONSTRAINT attendance_corrections_times_check CHECK (requested_in IS NOT NULL OR requested_out IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('holidays');
    }
};
