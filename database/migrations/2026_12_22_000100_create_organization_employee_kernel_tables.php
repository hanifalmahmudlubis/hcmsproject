<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kernel bersama (docs/07 §3 "Identitas & organisasi" + master lokasi/jadwal):
 * dipakai FK oleh hampir semua modul, karena itu dibuat paling awal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->bigInteger('tukin_base_amount')->default(0); // rupiah
            $table->timestampsTz();
        });

        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('org_units')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('level_name', 50); // Direktorat/Divisi/Departemen/... (konfigurable)
            $table->unsignedBigInteger('head_position_id')->nullable(); // FK ditambah setelah positions dibuat
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_position_id')->nullable()->constrained('positions')->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->smallInteger('bod_level')->nullable(); // 0=BOD … 4=BOD-4, null = non-struktural (docs/03)
            $table->boolean('is_structural')->default(false);
            $table->boolean('overtime_eligible')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::table('org_units', function (Blueprint $table) {
            $table->foreign('head_position_id')->references('id')->on('positions')->nullOnDelete();
            $table->index('head_position_id');
        });

        Schema::create('work_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->unsignedInteger('radius_m')->default(150);
            $table->string('timezone', 40)->default('Asia/Jakarta');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->jsonb('work_days'); // ISO weekday 1=Senin … 7=Minggu
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('late_tolerance_min')->default(0);
            $table->timestampsTz();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('employee_number', 30)->unique();
            $table->text('nik_ktp_enc')->nullable();
            $table->string('nik_ktp_hash', 64)->nullable()->index();
            $table->string('full_name');
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 1)->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('ptkp_status', 5)->default('TK/0');
            $table->text('npwp_enc')->nullable();
            $table->string('bank_name', 50)->nullable();
            $table->text('bank_account_enc')->nullable();
            $table->string('bpjs_kes_no', 30)->nullable();
            $table->string('bpjs_tk_no', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('employment_type', 20);
            $table->date('join_date');
            $table->date('permanent_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->foreignId('work_location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_override_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['status', 'full_name']);
        });

        Schema::create('employee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->string('type', 10)->default('DEFINITIF');
            $table->boolean('is_primary')->default(true);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->unsignedBigInteger('sk_document_id')->nullable(); // FK ke documents (Tahap 11)
            $table->timestampsTz();
            $table->index(['position_id', 'effective_from']);
            $table->index(['employee_id', 'effective_from']);
        });

        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('relation', 10);
            $table->string('name');
            $table->date('birth_date')->nullable();
            $table->boolean('is_dependent')->default(true);
            $table->string('education_level', 10)->nullable();
            $table->boolean('is_married')->default(false);
            $table->boolean('is_working')->default(false);
            $table->timestampsTz();
        });

        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->bigInteger('basic_salary'); // rupiah
            $table->date('effective_from');
            $table->string('reason')->nullable();
            $table->timestampsTz();
            $table->unique(['employee_id', 'effective_from']);
        });

        DB::statement('ALTER TABLE positions ADD CONSTRAINT positions_bod_level_check CHECK (bod_level IS NULL OR bod_level BETWEEN 0 AND 4)');
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_gender_check CHECK (gender IS NULL OR gender IN ('M','F'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_ptkp_check CHECK (ptkp_status IN ('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_type_check CHECK (employment_type IN ('PERMANENT','CONTRACT','OUTSOURCE','INTERN'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_status_check CHECK (status IN ('ACTIVE','INACTIVE','TERMINATED'))");
        DB::statement("ALTER TABLE employee_assignments ADD CONSTRAINT assignments_type_check CHECK (type IN ('DEFINITIF','PLT','PJS'))");
        DB::statement('ALTER TABLE employee_assignments ADD CONSTRAINT assignments_dates_check CHECK (effective_to IS NULL OR effective_to >= effective_from)');
        DB::statement("ALTER TABLE family_members ADD CONSTRAINT family_relation_check CHECK (relation IN ('SPOUSE','CHILD'))");
        DB::statement('ALTER TABLE employee_salaries ADD CONSTRAINT salaries_positive_check CHECK (basic_salary >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salaries');
        Schema::dropIfExists('family_members');
        Schema::dropIfExists('employee_assignments');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('work_locations');
        Schema::table('org_units', fn (Blueprint $t) => $t->dropForeign(['head_position_id']));
        Schema::dropIfExists('positions');
        Schema::dropIfExists('org_units');
        Schema::dropIfExists('grades');
    }
};
