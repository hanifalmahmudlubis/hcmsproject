# Hasil uji performa

Target: docs/12-TESTING-QA §5. Angka di bawah adalah hasil nyata pengukuran, bukan estimasi.

## 2026-12-21 — Tahap 13 (lokal, container 1 mesin, Postgres 16 lokal, PHP 8.3 tanpa OPcache tuning)

| Skenario | Target | Hasil | Status |
|---|---|---|---|
| Check-in API (geofence + foto selfie 5 KB), 500 karyawan berbeda | 500 dalam 5 menit, p95 < 2 dtk, error 0% | 500 request dalam **35,5 dtk** (konkurensi 20 — jauh lebih berat dari target ~1,7 req/dtk), p50 1.381 ms, **p95 1.600 ms**, maks 1.796 ms, **201 × 500 (error 0%)** | ✅ |
| Hitung payroll run reguler | 5.000 karyawan < 15 menit, worker tunggal | **5.554 item dalam 58,6 dtk** (satu proses, `PayrollRunService::calculate`, chunk 200), THP negatif 0 | ✅ |

Cara ulang:
- Check-in: buat 500 user+token (skrip seed sementara), jalankan `php artisan serve` dengan `PHP_CLI_SERVER_WORKERS=8`, tembak `POST /api/v1/attendance/check-in` multipart dari klien Node (fetch + FormData) dengan konkurensi 20, ukur latensi per request.
- Payroll: factory 5.000 karyawan + gaji + jabatan (+ keluarga tiap 3 orang), `createPeriod` → `createRun` → `calculate`, ukur waktu.

Catatan: server uji = `php artisan serve` (bukan PHP-FPM/nginx) dan DB di mesin yang sama; produksi (Supabase, jaringan) wajib diulang di staging sebelum go-live. Latensi check-in didominasi penyimpanan foto + kalkulasi status harian dalam transaksi berkunci.
