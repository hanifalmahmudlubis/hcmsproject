# ADR-0009: Keputusan white-label untuk rilis pertama
**Status:** Proposed · 2026-12-21 (menunggu keputusan pemilik)

**Konteks:** Produk white-label single-tenant (ADR-0004). Nama & identitas perusahaan diatur di `/settings/company` (company_settings) dan config; demo seeder memakai data sintetis tanpa brand nyata. Belum diputuskan: lisensi kode, nama produk, dan nama data demo.

**Usulan default:**
- Nama produk generik "HCMS" di kode; nama klien hanya lewat pengaturan identitas perusahaan per deployment.
- Data demo tetap sintetis (`@demo.test`, unit/jabatan fiktif); studi kasus klien tidak masuk repo.
- Lisensi: repo privat, lisensi proprietary per klien (bukan open source) — TODO pemilik.
- Logo/warna klien lewat pengaturan, bukan hardcode di view.

**Konsekuensi:** setiap deployment = satu tenant + satu konfigurasi identitas; tidak ada perubahan kode untuk rebrand.
