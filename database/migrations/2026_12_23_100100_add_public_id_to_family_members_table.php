<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PATCH /employees/{id}/family/{familyMember} butuh ID publik (docs/08 §1: id integer tidak diekspos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('family_members', fn (Blueprint $table) => $table->uuid('public_id')->nullable());
        DB::statement('UPDATE family_members SET public_id = gen_random_uuid() WHERE public_id IS NULL');
        Schema::table('family_members', function (Blueprint $table) {
            $table->uuid('public_id')->nullable(false)->change();
            $table->unique('public_id');
        });
    }

    public function down(): void
    {
        Schema::table('family_members', fn (Blueprint $table) => $table->dropColumn('public_id'));
    }
};
