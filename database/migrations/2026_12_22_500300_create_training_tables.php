<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pelatihan & sertifikasi (M12) — docs/07 §3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->string('type', 10);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quota')->nullable(); // null = tanpa batas
            $table->bigInteger('cost')->default(0); // rupiah
            $table->timestampsTz();
            $table->index('start_date');
        });

        Schema::create('training_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('PENDING');
            $table->decimal('score', 5, 2)->nullable();
            $table->foreignId('certificate_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestampsTz();
            $table->unique(['training_id', 'employee_id']);
            $table->index('employee_id');
            $table->index('certificate_document_id');
        });

        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('issuer')->nullable();
            $table->string('number', 100)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampsTz();
            $table->index('employee_id');
            $table->index('document_id');
            $table->index('expires_at');
        });

        DB::statement("ALTER TABLE trainings ADD CONSTRAINT trainings_type_check CHECK (type IN ('INTERNAL','EXTERNAL'))");
        DB::statement('ALTER TABLE trainings ADD CONSTRAINT trainings_dates_check CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE trainings ADD CONSTRAINT trainings_cost_check CHECK (cost >= 0)');
        DB::statement("ALTER TABLE training_participants ADD CONSTRAINT training_participants_status_check CHECK (status IN ('PENDING','APPROVED','REJECTED','ATTENDED','COMPLETED','CANCELLED'))");
        DB::statement('ALTER TABLE certifications ADD CONSTRAINT certifications_dates_check CHECK (expires_at IS NULL OR issued_at IS NULL OR expires_at >= issued_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('training_participants');
        Schema::dropIfExists('trainings');
    }
};
