# ADR-0003: Hosting app di server persisten, bukan serverless
**Status:** Accepted · 2026-12-21

**Konteks:** Butuh queue worker (payroll, PDF, email), scheduler (ALPHA harian, eskalasi), upload foto.

**Keputusan:** VPS (Nginx + PHP-FPM + Supervisor) atau Laravel Cloud/Forge, region dekat Supabase.

**Alternatif:** Vercel/serverless PHP — butuh layanan queue & cron eksternal, batas waktu eksekusi, cold start, pooler transaction mode.

**Konsekuensi:** (+) sederhana & lengkap. (−) perlu maintenance server (patch OS) jika VPS.
