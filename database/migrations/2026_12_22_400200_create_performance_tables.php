<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kinerja (docs/07 §3, docs/02 M10). Bobot = persentase numeric(7,4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_periods', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('DRAFT');
            $table->timestampsTz();
        });

        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('period_id')->constrained('performance_periods')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->decimal('self_score', 6, 2)->nullable();
            $table->decimal('manager_score', 6, 2)->nullable();
            $table->decimal('final_score', 6, 2)->nullable();
            $table->string('category', 10)->nullable();
            $table->string('status', 20)->default('TARGET_SETTING');
            $table->timestampsTz();
            $table->unique(['period_id', 'employee_id']);
            $table->index('employee_id');
            $table->index(['reviewer_id', 'status']);
        });

        Schema::create('kpi_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('performance_reviews')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('weight', 7, 4); // persen; total per review = 100 (divalidasi di aplikasi)
            $table->decimal('target', 16, 2);
            $table->decimal('actual', 16, 2)->nullable();
            $table->string('unit', 30);
            $table->string('polarity', 15)->default('HIGHER_BETTER');
            $table->decimal('score', 6, 2)->nullable();
            $table->timestampsTz();
            $table->index('review_id');
        });

        DB::statement("ALTER TABLE performance_periods ADD CONSTRAINT performance_periods_status_check CHECK (status IN ('DRAFT','OPEN','CLOSED'))");
        DB::statement('ALTER TABLE performance_periods ADD CONSTRAINT performance_periods_dates_check CHECK (end_date >= start_date)');
        DB::statement("ALTER TABLE performance_reviews ADD CONSTRAINT performance_reviews_status_check CHECK (status IN ('TARGET_SETTING','SELF_ASSESSMENT','MANAGER_ASSESSMENT','CALIBRATION','FINAL'))");
        DB::statement("ALTER TABLE performance_reviews ADD CONSTRAINT performance_reviews_category_check CHECK (category IS NULL OR category IN ('ISTIMEWA','BAIK','CUKUP','KURANG'))");
        DB::statement('ALTER TABLE kpi_items ADD CONSTRAINT kpi_items_weight_check CHECK (weight > 0 AND weight <= 100)');
        DB::statement("ALTER TABLE kpi_items ADD CONSTRAINT kpi_items_polarity_check CHECK (polarity IN ('HIGHER_BETTER','LOWER_BETTER'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_items');
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('performance_periods');
    }
};
