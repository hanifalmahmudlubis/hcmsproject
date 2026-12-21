<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ApprovalService::mirror() menyalin status approval (RETURNED/CANCELLED/CANCEL_PENDING) ke kolom status
 * pengajuan; CHECK awal belum mengizinkannya (requisition MPP & pendaftaran pelatihan = Approvable).
 */
return new class extends Migration
{
    private const EXTRA = "'RETURNED','CANCELLED','CANCEL_PENDING'";

    public function up(): void
    {
        DB::statement('ALTER TABLE job_requisitions DROP CONSTRAINT job_requisitions_status_check');
        DB::statement("ALTER TABLE job_requisitions ADD CONSTRAINT job_requisitions_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','CLOSED',".self::EXTRA.'))');
        DB::statement('ALTER TABLE training_participants DROP CONSTRAINT training_participants_status_check');
        DB::statement("ALTER TABLE training_participants ADD CONSTRAINT training_participants_status_check CHECK (status IN ('PENDING','APPROVED','REJECTED','ATTENDED','COMPLETED','CANCELLED','RETURNED','CANCEL_PENDING'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE job_requisitions DROP CONSTRAINT job_requisitions_status_check');
        DB::statement("ALTER TABLE job_requisitions ADD CONSTRAINT job_requisitions_status_check CHECK (status IN ('DRAFT','PENDING','APPROVED','REJECTED','CLOSED'))");
        DB::statement('ALTER TABLE training_participants DROP CONSTRAINT training_participants_status_check');
        DB::statement("ALTER TABLE training_participants ADD CONSTRAINT training_participants_status_check CHECK (status IN ('PENDING','APPROVED','REJECTED','ATTENDED','COMPLETED','CANCELLED'))");
    }
};
