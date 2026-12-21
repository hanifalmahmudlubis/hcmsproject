<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin (docs/07 §3, FR-PRM-*). Izin < 1 hari, jadi jam disimpan sebagai time pada `date`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('destination')->nullable();
            $table->text('reason');
            $table->string('attachment_path')->nullable(); // FR-PRM-02 lampiran opsional
            $table->string('status', 20)->default('PENDING');
            $table->timestampsTz();
            $table->index(['employee_id', 'date']);
            $table->index('status');
        });

        DB::statement("ALTER TABLE permission_requests ADD CONSTRAINT permission_requests_type_check CHECK (type IN ('TEMPORARY_LEAVE','PERSONAL','OFFICIAL'))");
        DB::statement('ALTER TABLE permission_requests ADD CONSTRAINT permission_requests_time_check CHECK (end_time > start_time)');
        DB::statement("ALTER TABLE permission_requests ADD CONSTRAINT permission_requests_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_requests');
    }
};
