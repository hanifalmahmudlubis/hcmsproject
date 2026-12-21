<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perjalanan dinas + realisasi biaya (docs/07 §3, FR-BT-*). Uang = bigint rupiah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_trips', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('requester_id')->constrained('employees')->restrictOnDelete();
            $table->string('destination');
            $table->boolean('is_overseas')->default(false);
            $table->text('purpose');
            $table->date('depart_date');
            $table->date('return_date');
            $table->bigInteger('total_budget')->default(0);
            $table->bigInteger('advance_amount')->default(0);
            $table->bigInteger('realized_amount')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->timestampsTz();
            $table->index('requester_id');
            $table->index(['status', 'depart_date']);
        });

        Schema::create('business_trip_participants', function (Blueprint $table) {
            $table->foreignId('business_trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->primary(['business_trip_id', 'employee_id']);
            $table->index('employee_id');
        });

        Schema::create('business_trip_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_trip_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20);
            $table->bigInteger('planned_amount')->default(0);
            $table->bigInteger('actual_amount')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestampsTz();
            $table->index('business_trip_id');
        });

        DB::statement("ALTER TABLE business_trips ADD CONSTRAINT business_trips_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING','COMPLETED'))");
        DB::statement('ALTER TABLE business_trips ADD CONSTRAINT business_trips_dates_check CHECK (return_date >= depart_date)');
        DB::statement('ALTER TABLE business_trips ADD CONSTRAINT business_trips_amounts_check CHECK (total_budget >= 0 AND advance_amount >= 0 AND (realized_amount IS NULL OR realized_amount >= 0))');
        DB::statement("ALTER TABLE business_trip_costs ADD CONSTRAINT business_trip_costs_category_check CHECK (category IN ('PER_DIEM','TRANSPORT','ACCOMMODATION','OTHER'))");
        DB::statement('ALTER TABLE business_trip_costs ADD CONSTRAINT business_trip_costs_amounts_check CHECK (planned_amount >= 0 AND (actual_amount IS NULL OR actual_amount >= 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('business_trip_costs');
        Schema::dropIfExists('business_trip_participants');
        Schema::dropIfExists('business_trips');
    }
};
