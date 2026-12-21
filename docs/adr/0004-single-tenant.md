# ADR-0004: Single-tenant per deployment untuk white-label
**Status:** Accepted · 2026-12-21

**Konteks:** Produk ingin bisa dijual ke perusahaan lain dengan mengganti nama PT.

**Keputusan:** Satu deployment + satu project Supabase per perusahaan. Identitas perusahaan di `company_settings`/`config/hcms.php`. Tidak ada `tenant_id` di tabel.

**Alternatif:** Multi-tenant satu DB (`tenant_id` + global scope) — risiko kebocoran data antar perusahaan (data gaji!) dan kompleksitas di setiap query.

**Konsekuensi:** (+) isolasi data kuat, cocok untuk klien BUMN/korporat yang sering mensyaratkan data terpisah. (−) biaya infra per klien; update perlu deploy ke banyak instance (otomatiskan via CI). Revisit jika target berubah menjadi SaaS banyak UKM.
