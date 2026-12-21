<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Engine approval generik (docs/04, docs/07 §3 "Approval").
 * Transaksi approval immutable: tanpa soft delete; approval_actions append-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_flows', function (Blueprint $table) {
            $table->id();
            $table->string('request_type', 30);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->boolean('escalation_enabled')->default(true);
            $table->timestampsTz();
        });

        Schema::create('approval_flow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flow_id')->constrained('approval_flows')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name');
            $table->string('approver_type', 30);
            $table->string('approver_value', 50)->nullable(); // level BOD / nama role / user_id — sesuai approver_type
            $table->jsonb('condition')->nullable();
            $table->unsignedSmallInteger('sla_hours')->nullable();
            $table->timestampsTz();
            $table->unique(['flow_id', 'sequence']);
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('approvable_type');
            $table->unsignedBigInteger('approvable_id');
            $table->foreignId('flow_id')->constrained('approval_flows')->restrictOnDelete();
            $table->foreignId('requester_id')->constrained('employees')->restrictOnDelete();
            $table->string('status', 20)->default('PENDING');
            $table->unsignedSmallInteger('current_step_sequence')->nullable();
            $table->foreignId('current_approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('current_role', 50)->nullable();
            $table->timestampTz('submitted_at');
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['approvable_type', 'approvable_id']);
            $table->index('requester_id');
            $table->index(['current_approver_id', 'status']);
            $table->index(['current_role', 'status']);
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('step_sequence')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); // null = sistem (eskalasi)
            $table->foreignId('on_behalf_of_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index('approval_request_id');
            $table->index('actor_id');
            $table->index('on_behalf_of_id');
        });

        Schema::create('approval_delegations', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('delegator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('delegatee_id')->constrained('users')->cascadeOnDelete();
            $table->string('request_type', 30)->nullable(); // null = semua jenis
            $table->date('start_date');
            $table->date('end_date');
            $table->timestampsTz();
            $table->index(['delegator_id', 'start_date', 'end_date']);
            $table->index('delegatee_id');
        });

        $types = "'LEAVE','PERMISSION','OVERTIME','BUSINESS_TRIP','ATTENDANCE_CORRECTION','TRAINING','MPP'";

        // "request_type unique aktif": hanya satu flow aktif per jenis.
        DB::statement('CREATE UNIQUE INDEX approval_flows_active_type_unique ON approval_flows (request_type) WHERE is_active');
        DB::statement("ALTER TABLE approval_flows ADD CONSTRAINT approval_flows_type_check CHECK (request_type IN ($types))");
        DB::statement("ALTER TABLE approval_flow_steps ADD CONSTRAINT approval_steps_approver_type_check CHECK (approver_type IN ('DIRECT_SUPERIOR','SUPERIOR_AT_LEVEL','ROLE','USER'))");
        DB::statement('ALTER TABLE approval_flow_steps ADD CONSTRAINT approval_steps_sequence_check CHECK (sequence >= 1)');
        DB::statement("ALTER TABLE approval_requests ADD CONSTRAINT approval_requests_status_check CHECK (status IN ('PENDING','APPROVED','REJECTED','RETURNED','CANCELLED','CANCEL_PENDING'))");
        DB::statement("ALTER TABLE approval_actions ADD CONSTRAINT approval_actions_action_check CHECK (action IN ('SUBMIT','APPROVE','REJECT','RETURN','RESUBMIT','CANCEL','ESCALATED'))");
        // Reject & return wajib catatan (docs/04 §6.4).
        DB::statement("ALTER TABLE approval_actions ADD CONSTRAINT approval_actions_note_check CHECK (action NOT IN ('REJECT','RETURN') OR length(trim(coalesce(note, ''))) > 0)");
        DB::statement("ALTER TABLE approval_delegations ADD CONSTRAINT approval_delegations_type_check CHECK (request_type IS NULL OR request_type IN ($types))");
        DB::statement('ALTER TABLE approval_delegations ADD CONSTRAINT approval_delegations_dates_check CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE approval_delegations ADD CONSTRAINT approval_delegations_self_check CHECK (delegator_id <> delegatee_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_delegations');
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_flow_steps');
        Schema::dropIfExists('approval_flows');
    }
};
