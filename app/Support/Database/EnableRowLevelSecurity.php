<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\DB;

/**
 * Setelah migrate selesai, aktifkan RLS (tanpa policy = deny-all) di SEMUA tabel schema public.
 * Tujuan: menutup Supabase Data API (PostgREST) — app Laravel konek sebagai owner tabel
 * sehingga tidak terkena RLS. Lihat docs/09 §5. Idempoten.
 */
class EnableRowLevelSecurity
{
    public function handle(MigrationsEnded $event): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        self::run();
    }

    public static function run(): void
    {
        DB::statement(<<<'SQL'
            DO $$
            DECLARE r record;
            BEGIN
                FOR r IN SELECT c.relname FROM pg_class c
                         JOIN pg_namespace n ON n.oid = c.relnamespace
                         WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND NOT c.relrowsecurity
                LOOP
                    EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', r.relname);
                END LOOP;
            END $$;
        SQL);
    }
}
