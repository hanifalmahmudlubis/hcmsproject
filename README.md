# HCMS — Human Capital Management System (White-label)

Project pribadi. Studi kasus: BUMN manufaktur kedirgantaraan (contoh: PT Dirgantara Indonesia).
Nama perusahaan, logo, dan aturan payroll **disimpan sebagai konfigurasi**, bukan hardcode, sehingga produk bisa dijual ke perusahaan lain cukup dengan mengganti konfigurasi `company`.

> Catatan legal: project ini **tidak berafiliasi** dengan PT Dirgantara Indonesia. Jangan memakai logo/merek resmi mereka di demo publik atau materi jual. Gunakan nama dummy (misalnya "PT Contoh Aero") di demo.

## Stack (keputusan awal)
- **Laravel 12** (PHP 8.3+) — web (Blade + Livewire 3) + REST API `/api/v1` (Sanctum)
- **Supabase** — PostgreSQL 15+ (database) + Storage (dokumen, foto absen) via S3-compatible API
- Web saja (responsive, bisa dibuka dari HP untuk absen)

## Setup lokal
```bash
cp .env.example .env            # isi DB_* (Postgres lokal atau Supabase dev)
composer install
composer require --dev larastan/larastan:^3.0   # sekali saja, lalu commit composer.json/lock
php artisan key:generate
php artisan migrate --seed      # data demo lokal/staging (lihat "Akun demo" di bawah)
npm install && npm run build
php artisan serve
./vendor/bin/pest               # test (DB: hcms_test)
```
> Adapter Supabase Storage (`league/flysystem-aws-s3-v3`) dipasang saat Tahap 4.

## Daftar dokumen
| # | Dokumen | Isi |
|---|---|---|
| 1 | [PRD](docs/01-PRD.md) | Tujuan, persona, scope, fitur, prioritas, metrik sukses |
| 2 | [Functional Requirements](docs/02-FUNCTIONAL-REQUIREMENTS.md) | Kebutuhan detail per modul + acceptance criteria |
| 3 | [Organisasi & BOD](docs/03-ORGANIZATION-BOD.md) | Hierarki BOD s/d BOD-4, struktur org, aturan atasan |
| 4 | [Approval Workflow](docs/04-APPROVAL-WORKFLOW.md) | Engine approval generik, alur cuti, state machine, diagram |
| 5 | [Payroll Calculation](docs/05-PAYROLL-CALCULATION.md) | Rumus gaji, tunjangan, lembur, BPJS, PPh 21, slip |
| 6 | [Architecture](docs/06-ARCHITECTURE.md) | Arsitektur sistem, layer, folder, integrasi Supabase |
| 7 | [Database Design](docs/07-DATABASE-DESIGN.md) | ERD + definisi tabel |
| 8 | [API Specification](docs/08-API-SPEC.md) | Endpoint REST, format response, error code |
| 9 | [Security & RBAC](docs/09-SECURITY-RBAC.md) | Role, permission, data privacy (UU PDP), audit |
| 10 | [UI/UX & Sitemap](docs/10-UI-UX-SITEMAP.md) | Sitemap, halaman per role, komponen, state |
| 11 | [Roadmap & Sprint](docs/11-ROADMAP-SPRINT.md) | Fase MVP → v2, breakdown sprint |
| 12 | [Testing & QA](docs/12-TESTING-QA.md) | Strategi test, test case kritis |
| 13 | [Deployment & DevOps](docs/13-DEPLOYMENT.md) | Environment, CI/CD, backup, monitoring |
| 14 | [Coding Conventions](docs/14-CODING-CONVENTIONS.md) | Standar kode, git flow, Definition of Done |
| 15 | [Glossary](docs/15-GLOSSARY.md) | Istilah HR & teknis |
| 16 | [Design System](docs/16-DESIGN-SYSTEM.md) | Warna, tipografi, layout, komponen UI, status badge |
| 17 | [**Tahapan Implementasi**](docs/17-IMPLEMENTATION-STAGES.md) | Urutan kerja Tahap 0–13, exit criteria, papan status fitur. **Mulai dari sini saat ngoding** |
| — | [ADR](docs/adr/README.md) | 7 Architecture Decision Records |
| — | [AGENTS.md](AGENTS.md) | Instruksi utama untuk semua AI coding agent |
| — | [CLAUDE.md](CLAUDE.md) | Tambahan khusus Claude Code (meng-import AGENTS.md) |
| — | [.agents/rules/](.agents/rules/) | 12 aturan detail agent: stages, architecture, database, api, security, payroll, approval, attendance, frontend, testing, git, review-checklist |

## Status
Dokumen versi **0.1 (draft)** — 21 Desember 2026. Semua angka regulasi (BPJS, PPh 21, UMK, lembur) adalah **referensi yang wajib diverifikasi ulang** ke regulasi terbaru/HR legal sebelum dipakai produksi.

## Akun demo (hanya local/staging; password semua: `password123`)
20 karyawan sintetis, semuanya punya akun login. Akun role: `bod@` (Direktur Produksi), `manager@` (Manager Produksi),
`employee@` (Staf Produksi), `hr.admin@`, `payroll.officer@`, `payroll.approver@` (Staf Keuangan & SDM) — semua `@demo.test`.
Karyawan lain: `karyawan01@demo.test` … (BOD → role `bod`, BOD-1..4 → `manager`, staf → `employee`; semua plus `employee`).
Akun non-karyawan: `super.admin@`, `hr.recruiter@`, `hr.training@`, `finance@` (`@demo.test`).
Asisten Manager Produksi sengaja kosong (demo resolver atasan naik level). `DemoActivitySeeder` mengisi data contoh tiap modul.
