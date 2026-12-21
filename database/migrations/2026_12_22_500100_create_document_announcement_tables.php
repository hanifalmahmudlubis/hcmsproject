<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dokumen karyawan (M13) & pengumuman (M14) — docs/07 §3.
 * documents dibuat sebelum training karena certifications/training_participants FK ke sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('category', 20);
            $table->string('title');
            $table->string('number', 100)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('path'); // object key di private bucket, nama di-random (FR-DOC-05)
            $table->string('mime', 100);
            $table->unsignedBigInteger('size'); // byte
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['employee_id', 'category']);
            $table->index('expires_at');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('title');
            $table->text('body_html'); // wajib disanitasi sebelum disimpan
            $table->jsonb('audience')->nullable(); // null = semua karyawan
            $table->boolean('is_pinned')->default(false);
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('expire_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['publish_at', 'expire_at']);
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('read_at');
            $table->unique(['announcement_id', 'user_id']);
            $table->index('user_id');
        });

        DB::statement("ALTER TABLE documents ADD CONSTRAINT documents_category_check CHECK (category IN ('CONTRACT','SK','CERTIFICATE','DIPLOMA','KTP','OTHER'))");
        DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_dates_check CHECK (expires_at IS NULL OR issued_at IS NULL OR expires_at >= issued_at)');
        DB::statement('ALTER TABLE announcements ADD CONSTRAINT announcements_dates_check CHECK (expire_at IS NULL OR publish_at IS NULL OR expire_at > publish_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('documents');
    }
};
