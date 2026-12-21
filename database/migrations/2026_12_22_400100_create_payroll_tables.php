<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payroll (docs/07 §3 "Payroll", docs/05). Uang = bigint rupiah; persentase numeric(7,4).
 * Transaksi payroll tidak memakai soft delete (immutable setelah LOCKED).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('kind', 10);
            $table->boolean('is_taxable')->default(false);
            $table->string('calculator_class')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        // Tarif/batas ber-effective_from (BPJS, batas upah, tarif anak/pendidikan, bulan bayar T_DIK).
        Schema::create('payroll_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60);
            $table->jsonb('value');
            $table->date('effective_from');
            $table->timestampsTz();
            $table->unique(['key', 'effective_from']);
        });

        Schema::create('tax_ter_rates', function (Blueprint $table) {
            $table->id();
            $table->string('category', 1);
            $table->bigInteger('min_income');
            $table->bigInteger('max_income')->nullable(); // null = tanpa batas atas
            $table->decimal('rate', 7, 4);
            $table->date('effective_from');
            $table->timestampsTz();
            $table->index(['category', 'effective_from', 'min_income']);
        });

        Schema::create('tax_progressive_rates', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('min_pkp');
            $table->bigInteger('max_pkp')->nullable();
            $table->decimal('rate', 7, 4);
            $table->date('effective_from');
            $table->timestampsTz();
            $table->index(['effective_from', 'min_pkp']);
        });

        Schema::create('ptkp_amounts', function (Blueprint $table) {
            $table->id();
            $table->string('status', 5);
            $table->bigInteger('amount');
            $table->date('effective_from');
            $table->timestampsTz();
            $table->unique(['status', 'effective_from']);
        });

        Schema::create('overtime_rules', function (Blueprint $table) {
            $table->id();
            $table->string('day_type', 20);
            $table->unsignedSmallInteger('hour_from');
            $table->unsignedSmallInteger('hour_to');
            $table->decimal('multiplier', 5, 2);
            $table->date('effective_from');
            $table->timestampsTz();
            $table->index(['day_type', 'effective_from']);
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->smallInteger('year');
            $table->smallInteger('month');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('cutoff_start');
            $table->date('cutoff_end');
            $table->timestampsTz();
            $table->unique(['year', 'month']);
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('period_id')->constrained('payroll_periods')->restrictOnDelete();
            $table->string('type', 10)->default('REGULAR');
            $table->string('status', 12)->default('DRAFT');
            $table->timestampTz('calculated_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('locked_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->unsignedSmallInteger('progress')->default(0); // persen 0–100
            $table->timestampsTz();
            $table->index(['period_id', 'status']);
            $table->index('locked_by');
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('run_id')->constrained('payroll_runs')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->bigInteger('gross')->default(0);
            $table->bigInteger('total_deduction')->default(0);
            $table->bigInteger('take_home_pay')->default(0); // boleh negatif → flag anomali, tidak di-publish
            $table->bigInteger('pph21')->default(0);
            $table->jsonb('calculation_snapshot')->nullable();
            $table->string('payslip_path')->nullable();
            $table->timestampsTz();
            $table->unique(['run_id', 'employee_id']);
            $table->index('employee_id');
        });

        Schema::create('payroll_item_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('component_id')->constrained('payroll_components')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->decimal('quantity', 10, 2)->nullable();
            $table->string('note')->nullable();
            $table->timestampsTz();
            $table->index('payroll_item_id');
            $table->index('component_id');
        });

        // Koreksi setelah LOCKED → masuk periode target berikutnya. amount bertanda (+/−).
        Schema::create('payroll_adjustments', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('target_period_id')->constrained('payroll_periods')->restrictOnDelete();
            $table->foreignId('component_id')->constrained('payroll_components')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index('employee_id');
            $table->index('target_period_id');
            $table->index('component_id');
            $table->index('created_by');
        });

        // Guard T_DIK 1×/tahun (docs/05 §4.4).
        Schema::create('annual_allowance_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->smallInteger('year');
            $table->foreignId('component_id')->constrained('payroll_components')->restrictOnDelete();
            $table->foreignId('payroll_item_id')->constrained()->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['employee_id', 'year', 'component_id']);
            $table->index('component_id');
            $table->index('payroll_item_id');
        });

        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->bigInteger('principal');
            $table->bigInteger('installment');
            $table->bigInteger('remaining');
            $table->foreignId('start_period_id')->constrained('payroll_periods')->restrictOnDelete();
            $table->timestampsTz();
            $table->index('employee_id');
            $table->index('start_period_id');
        });

        DB::statement("ALTER TABLE payroll_components ADD CONSTRAINT payroll_components_kind_check CHECK (kind IN ('EARNING','DEDUCTION','EMPLOYER'))");
        DB::statement("ALTER TABLE tax_ter_rates ADD CONSTRAINT tax_ter_rates_category_check CHECK (category IN ('A','B','C'))");
        DB::statement('ALTER TABLE tax_ter_rates ADD CONSTRAINT tax_ter_rates_range_check CHECK (min_income >= 0 AND (max_income IS NULL OR max_income >= min_income) AND rate >= 0)');
        DB::statement('ALTER TABLE tax_progressive_rates ADD CONSTRAINT tax_progressive_rates_range_check CHECK (min_pkp >= 0 AND (max_pkp IS NULL OR max_pkp >= min_pkp) AND rate >= 0)');
        DB::statement("ALTER TABLE ptkp_amounts ADD CONSTRAINT ptkp_amounts_status_check CHECK (status IN ('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3'))");
        DB::statement('ALTER TABLE ptkp_amounts ADD CONSTRAINT ptkp_amounts_positive_check CHECK (amount >= 0)');
        DB::statement("ALTER TABLE overtime_rules ADD CONSTRAINT overtime_rules_day_type_check CHECK (day_type IN ('WORKDAY','REST_DAY'))");
        DB::statement('ALTER TABLE overtime_rules ADD CONSTRAINT overtime_rules_hours_check CHECK (hour_from >= 1 AND hour_to >= hour_from AND multiplier > 0)');
        DB::statement('ALTER TABLE payroll_periods ADD CONSTRAINT payroll_periods_month_check CHECK (month BETWEEN 1 AND 12)');
        DB::statement('ALTER TABLE payroll_periods ADD CONSTRAINT payroll_periods_dates_check CHECK (end_date >= start_date AND cutoff_end >= cutoff_start)');
        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_type_check CHECK (type IN ('REGULAR','THR','OFFCYCLE'))");
        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_status_check CHECK (status IN ('DRAFT','CALCULATED','REVIEWED','LOCKED','PUBLISHED'))");
        DB::statement('ALTER TABLE payroll_runs ADD CONSTRAINT payroll_runs_progress_check CHECK (progress BETWEEN 0 AND 100)');
        DB::statement('ALTER TABLE employee_loans ADD CONSTRAINT employee_loans_amounts_check CHECK (principal > 0 AND installment > 0 AND remaining >= 0 AND remaining <= principal)');
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_loans');
        Schema::dropIfExists('annual_allowance_payments');
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('payroll_item_lines');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('overtime_rules');
        Schema::dropIfExists('ptkp_amounts');
        Schema::dropIfExists('tax_progressive_rates');
        Schema::dropIfExists('tax_ter_rates');
        Schema::dropIfExists('payroll_settings');
        Schema::dropIfExists('payroll_components');
    }
};
