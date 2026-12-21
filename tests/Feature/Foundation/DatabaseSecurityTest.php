<?php

use Illuminate\Support\Facades\DB;

// TC-SEC-02 — semua tabel schema public wajib RLS enabled (menutup Supabase Data API). docs/09 §5.
it('enables row level security on every public table', function () {
    $missing = DB::table('pg_class as c')
        ->join('pg_namespace as n', 'n.oid', '=', 'c.relnamespace')
        ->where('n.nspname', 'public')
        ->whereIn('c.relkind', ['r', 'p'])
        ->where('c.relrowsecurity', false)
        ->pluck('c.relname');

    expect($missing->all())->toBe([]);
});
