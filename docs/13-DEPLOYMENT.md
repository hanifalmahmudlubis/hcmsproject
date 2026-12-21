# 13 — Deployment & DevOps

## 1. Environment
| Env | App | Database | Keterangan |
|---|---|---|---|
| local | `php artisan serve` / Laravel Herd / Sail | Postgres lokal (Docker) **atau** Supabase project dev | Data dummy |
| staging | VPS/Forge/Laravel Cloud | Supabase project staging (terpisah) | Mirip produksi, data sintetis |
| production | VPS/Laravel Cloud (region dekat Supabase, mis. Singapore) | Supabase project production | Backup + PITR |

Jangan pernah memakai database produksi untuk dev/test.

## 2. Hosting app
Laravel butuh proses persisten untuk queue worker & scheduler → pilih **VPS (Nginx + PHP-FPM + Supervisor)** atau **Laravel Cloud/Forge**. Serverless (Vercel) tidak direkomendasikan untuk v1 karena worker/scheduler dan upload foto (lihat ADR-0003).

Proses:
- Web: Nginx → PHP-FPM 8.3 (OPcache on)
- Worker: `php artisan queue:work --tries=3 --max-time=3600` (Supervisor, ≥ 2 proses)
- Scheduler: cron `* * * * * php artisan schedule:run`

## 3. Konfigurasi `.env` (contoh, tanpa nilai rahasia)
```
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true   # wajib di HTTPS (temuan pentest Tahap 13)
HCMS_ENFORCE_TWO_FACTOR=true
APP_FALLBACK_LOCALE=en      # pesan validasi bawaan framework (terjemahan id belum ada)
APP_TIMEZONE=UTC
HCMS_DISPLAY_TIMEZONE=Asia/Jakarta

DB_CONNECTION=pgsql
DB_HOST=<supabase-pooler-host>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=<app-role>
DB_PASSWORD=<secret>
DB_SSLMODE=require

FILESYSTEM_DISK=supabase
SUPABASE_S3_ENDPOINT=https://<project-ref>.supabase.co/storage/v1/s3
SUPABASE_S3_REGION=<region>
SUPABASE_S3_KEY=<secret>
SUPABASE_S3_SECRET=<secret>
SUPABASE_S3_BUCKET=hcms-private

QUEUE_CONNECTION=database
MAIL_MAILER=smtp
```
Disk `supabase` di `config/filesystems.php` memakai driver `s3` dengan `use_path_style_endpoint=true`.

## 4. CI/CD (GitHub Actions)
```
on: pull_request, push main
jobs:
  test:
    services: postgres:15
    steps: checkout → setup-php 8.3 → composer install → pint --test → (larastan) → pest --parallel → composer audit
  deploy (main only, setelah test hijau):
    → deploy ke staging otomatis
    → production: manual approval (environment protection)
```
Deploy script: `composer install --no-dev -o` → `php artisan migrate --force` → `config:cache route:cache view:cache` → `queue:restart`.
Migration destruktif tidak boleh dalam deploy yang sama dengan perubahan kode yang membutuhkannya (expand/contract).

## 5. Backup & recovery
- Supabase: daily backup (plan Pro) + PITR jika tersedia di plan.
- Tambahan: `pg_dump` terenkripsi harian ke storage terpisah (retensi 30 hari) — karena backup harus ada di luar satu vendor.
- Storage bucket: sinkron berkala ke backup terpisah.
- **Uji restore** tiap kuartal (backup yang tidak pernah diuji = belum tentu ada).
- Target: RPO ≤ 24 jam (≤ menit dengan PITR), RTO ≤ 4 jam.
- Skrip: `scripts/db-backup.sh` (pg_dump custom format → AES-256 + PBKDF2 via `openssl`, hapus > 30 hari) dan `scripts/db-restore.sh` (dekripsi → `pg_restore` ke DB **kosong**). Variabel: `DATABASE_URL`/`TARGET_DATABASE_URL`, `BACKUP_PASSPHRASE` (simpan di secret manager, bukan di repo). Jadwalkan via cron server, mis. `15 2 * * * DATABASE_URL=… BACKUP_PASSPHRASE=… /app/scripts/db-backup.sh /backups`, lalu sinkron folder ke storage lain.
- **Uji restore 2026-12-21 (lokal, Postgres 16):** backup DB demo ter-seed (277 KB terenkripsi) → restore ke DB baru → jumlah tabel 70=70, karyawan 54=54, user 10=10, payroll_settings 8=8. Langkah uji: buat DB kosong, jalankan restore, bandingkan `count(*)` tabel kunci, `php artisan migrate:status` harus "Ran" semua. Ulangi di staging terhadap backup Supabase nyata sebelum go-live.

## 6. Monitoring & observability
- Error tracking: Sentry (atau Flare). Scrub data sensitif.
- Log terstruktur JSON dengan `request_id`, `user_id` (bukan nama/NIK).
- Health check `/up` (Laravel bawaan) + uptime monitor.
- Metrik penting: gagal job queue, durasi payroll run, error rate check-in, approval melewati SLA.
- Alert: queue gagal > 0 untuk job payroll, error rate > 2%, disk/DB koneksi.

## 7. Release & rollback
- Semantic versioning + CHANGELOG.
- Rollback kode: deploy ulang tag sebelumnya. Rollback migration hanya jika `down()` aman; untuk perubahan data, pakai migration maju (forward fix).
- Payroll tidak boleh di-deploy ulang saat run berstatus CALCULATED/REVIEWED tanpa koordinasi.
