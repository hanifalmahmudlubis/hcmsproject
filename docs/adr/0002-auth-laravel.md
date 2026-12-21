# ADR-0002: Auth Laravel (Sanctum), bukan Supabase Auth
**Status:** Accepted · 2026-12-21

**Konteks:** Supabase menyediakan Auth + RLS, tetapi seluruh akses data lewat Laravel dan RBAC kompleks (scope hierarki BOD).

**Keputusan:** Autentikasi & otorisasi di Laravel (session web + Sanctum token API + spatie/permission). Supabase hanya sebagai Postgres + Storage. Data API Supabase dikunci (RLS deny-all / schema tidak diekspos).

**Alternatif:** Supabase Auth + RLS policy per tabel — dua sumber kebenaran auth dan logika otorisasi terpecah antara SQL policy dan PHP.

**Konsekuensi:** (+) satu model keamanan, mudah dites di Pest. (−) tidak memakai fitur realtime/auth Supabase; vendor lock-in rendah (bisa pindah ke Postgres mana pun).
