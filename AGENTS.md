# AGENTS.md — Instruksi untuk AI Coding Agent

Berlaku untuk semua AI agent (Claude Code, Codex, Cursor, Copilot, dll) yang bekerja di repo ini.
Aturan detail per topik ada di [`.agents/rules/`](.agents/rules/). **Baca file rule yang relevan sebelum mengubah area tersebut.**

## 1. Konteks project
- **Produk:** HCMS (Human Capital Management System) white-label. Studi kasus BUMN kedirgantaraan, tapi **tidak boleh ada nama/brand perusahaan nyata di kode** — hanya di seeder demo & config.
- **Stack:** Laravel 12, PHP 8.3, Blade + Livewire 3 + Tailwind, REST API `/api/v1` (Sanctum), PostgreSQL di **Supabase** (DB + Storage S3). Auth & RBAC di Laravel (bukan Supabase Auth). Test: Pest. Format: Pint. Static analysis: Larastan.
- **Pemilik:** developer tunggal, berbahasa Indonesia. Jawab dalam Bahasa Indonesia; istilah teknis boleh Inggris.

## 1b. Tahapan kerja (WAJIB)
Project dikerjakan **bertahap**, bukan sekaligus. Urutan & exit criteria ada di `docs/17-IMPLEMENTATION-STAGES.md`; aturan ringkas di `.agents/rules/stages.md`.
- Kerjakan **hanya tahap yang sedang berjalan** (lihat papan status §4 dokumen itu). Jika tidak jelas, tanyakan tahap mana.
- Tahap 1 = kerangka semua fitur (stub 501 + halaman "Dalam pengembangan"), **tanpa logika bisnis dan tanpa data palsu**.
- Perubahan di luar tahap berjalan → berhenti & laporkan.

## 2. Sumber kebenaran (baca sesuai kebutuhan, jangan semua)
| Butuh tahu | Baca |
|---|---|
| Urutan kerja & status tahap | `docs/17-IMPLEMENTATION-STAGES.md` |
| Scope & prioritas | `docs/01-PRD.md` |
| Aturan bisnis per modul | `docs/02-FUNCTIONAL-REQUIREMENTS.md` |
| Hierarki BOD & resolver atasan | `docs/03-ORGANIZATION-BOD.md` |
| Approval | `docs/04-APPROVAL-WORKFLOW.md` |
| Rumus gaji/pajak | `docs/05-PAYROLL-CALCULATION.md` |
| Struktur kode & layer | `docs/06-ARCHITECTURE.md` |
| Skema DB | `docs/07-DATABASE-DESIGN.md` |
| Kontrak API | `docs/08-API-SPEC.md` |
| Keamanan & role | `docs/09-SECURITY-RBAC.md` |
| UI | `docs/10-UI-UX-SITEMAP.md`, `docs/16-DESIGN-SYSTEM.md` |
| Keputusan arsitektur | `docs/adr/` |

Jika kode dan dokumen bertentangan: **berhenti, laporkan**, jangan memilih sendiri diam-diam. Jika keputusan baru diambil, perbarui dokumen/ADR dalam PR yang sama.

## 3. Perintah
```bash
composer install && npm install
php artisan migrate --seed          # DB lokal / Supabase dev — JANGAN produksi
php artisan test --parallel         # atau: ./vendor/bin/pest
./vendor/bin/pint                   # format
./vendor/bin/phpstan analyse        # Larastan (pasang dulu: composer require --dev larastan/larastan:^3.0)
npm run dev                         # aset Vite
```

## 4. Alur kerja wajib
1. **Pahami dulu:** baca file terkait & pola yang sudah ada. Cari implementasi serupa sebelum membuat baru.
2. **Rencana singkat** untuk tugas > 1 file: file yang diubah, urutan, test.
3. **Perubahan kecil & terfokus.** Satu PR = satu tujuan. Jangan refactor di luar scope.
4. **Test dulu / bersama kode** (lihat `.agents/rules/testing.md`). Bug fix = regression test.
5. **Verifikasi:** jalankan Pint, Larastan, test. Laporkan hasil **apa adanya** — jangan klaim lulus jika tidak dijalankan.
6. **Laporan akhir:** file diubah, alasan, cara test, risiko tersisa, hal yang belum diverifikasi.

## 5. Aturan keras (NEVER)
- ❌ Menjalankan perintah ke database **production** atau memakai kredensial produksi.
- ❌ `migrate:fresh`, `db:wipe`, `DROP`, `TRUNCATE`, update massal tanpa izin eksplisit.
- ❌ Commit `.env`, kunci, token, dump DB, atau data karyawan asli. Data contoh = sintetis.
- ❌ Menaruh Supabase `anon`/`service_role` key di frontend/Blade/JS.
- ❌ Mematikan/mem-bypass listener RLS otomatis (`EnableRowLevelSecurity`) — semua tabel `public` wajib RLS enabled.
- ❌ `float` untuk uang. `eval`/formula string untuk payroll.
- ❌ Query bisnis di controller, Blade, atau Livewire view — gunakan Action/Service.
- ❌ Endpoint/aksi tanpa Policy/authorization + scope data.
- ❌ Mengubah payroll run berstatus LOCKED/PUBLISHED.
- ❌ Menambah dependency Composer/NPM tanpa justifikasi tertulis di laporan/PR.
- ❌ Mengarang API Laravel/package, tarif pajak, atau aturan hukum. Jika tidak yakin → tandai `TODO(verify):` dan laporkan.
- ❌ `git push --force`, rewrite history, hapus branch, tanpa instruksi.
- ❌ Hardcode nama perusahaan klien di kode.

## 6. Aturan wajib (ALWAYS)
- ✅ `FormRequest` untuk validasi input; `JsonResource` untuk output API.
- ✅ Transaksi DB + `lockForUpdate()` untuk saldo cuti, approval, absensi harian, payroll.
- ✅ Waktu server (bukan device) untuk absensi; simpan UTC.
- ✅ Enum PHP untuk status. Error domain dengan kode string (`LEAVE_BALANCE_INSUFFICIENT`).
- ✅ Audit log untuk aksi sensitif (gaji, approval, role, konfigurasi).
- ✅ Teks UI lewat `__()`; komponen UI dari `components/ui`.
- ✅ Perbarui `docs/` jika kontrak API, skema, atau aturan bisnis berubah.

## 7. Saat ragu
Ajukan **satu** pertanyaan yang spesifik bila keputusan mengubah hasil secara substansial (aturan bisnis, skema, keamanan). Untuk hal kecil: pilih default yang aman, nyatakan asumsinya, lanjutkan.

## 8. Index aturan detail
| File | Kapan dibaca |
|---|---|
| `.agents/rules/architecture.md` | Membuat modul/class baru |
| `.agents/rules/database.md` | Migration, model, query |
| `.agents/rules/api.md` | Endpoint API |
| `.agents/rules/security.md` | Auth, policy, upload, data sensitif |
| `.agents/rules/payroll.md` | Apa pun yang menyentuh gaji/pajak/tunjangan |
| `.agents/rules/approval.md` | Pengajuan & approval |
| `.agents/rules/attendance.md` | Absensi, geofence, jadwal |
| `.agents/rules/frontend.md` | Blade, Livewire, Tailwind |
| `.agents/rules/testing.md` | Menulis test |
| `.agents/rules/git.md` | Commit, branch, PR |
| `.agents/rules/stages.md` | Awal setiap sesi / sebelum mulai tahap |
| `.agents/rules/review-checklist.md` | Sebelum menyatakan selesai |
