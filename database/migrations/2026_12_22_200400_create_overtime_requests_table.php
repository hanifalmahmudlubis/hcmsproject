<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lembur (docs/07 §3, FR-OT-*). planned_* timestamptz karena lembur bisa lewat tengah malam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->timestampTz('planned_start');
            $table->timestampTz('planned_end');
            $table->unsignedSmallInteger('actual_minutes')->nullable(); // irisan rencana & absen (FR-OT-03)
            $table->text('reason');
            $table->boolean('is_holiday')->default(false);
            $table->string('status', 20)->default('PENDING');
            $table->timestampsTz();
            $table->index(['employee_id', 'date']);
            $table->index('status');
        });

        DB::statement('ALTER TABLE overtime_requests ADD CONSTRAINT overtime_requests_planned_check CHECK (planned_end > planned_start)');
        DB::statement("ALTER TABLE overtime_requests ADD CONSTRAINT overtime_requests_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
