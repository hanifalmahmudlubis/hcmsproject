# 09 — Security, RBAC & Data Privacy

## 1. Role default

| Role | Deskripsi |
|---|---|
| `employee` | Semua karyawan (default) |
| `manager` | Otomatis efektif jika memegang jabatan struktural (BOD s/d BOD-4) |
| `bod` | Direksi |
| `hr_admin` | Kelola karyawan, org, cuti, absen, dokumen |
| `hr_recruiter` | Rekrutmen |
| `hr_training` | Pelatihan |
| `payroll_officer` | Kalkulasi & review payroll |
| `payroll_approver` | Lock & publish payroll |
| `finance` | Approval & realisasi dinas |
| `super_admin` | Konfigurasi sistem, user, role (tanpa otomatis akses slip gaji — lihat §3) |
| `integration` | Service account API (abilities terbatas) |

## 2. Permission (contoh penamaan `modul.aksi`)
`employee.view|create|update|import|mutate`, `org.view|manage`, `attendance.view|manage|correct`, `leave.view|manage`, `approval.flow.manage`, `payroll.view|manage|configure|lock|publish|export`, `performance.view|manage`, `recruitment.manage`, `training.manage`, `document.view|manage`, `announcement.manage`, `audit.view`, `system.configure`.

## 3. Scope data (row-level, di Laravel Policy/Query Scope)
Permission saja tidak cukup — **siapa boleh melihat baris mana**:

| Aktor | Scope |
|---|---|
| Employee | Data milik sendiri |
| Manager | Diri + seluruh bawahan (rekursif di bawah jabatannya) |
| BOD | Unit di bawah direktoratnya (Dirut: semua) |
| HR Admin | Semua (atau unit tertentu jika `hr_scope_unit_id` diset, untuk HR per site) |
| Payroll | Data payroll semua; **slip gaji BOD** hanya untuk `payroll_approver` (konfigurable) |
| Super admin | Konfigurasi; **tidak** otomatis melihat gaji (separation of duties) |

Implementasi: `EmployeeScope::visibleTo(User $user)` dipakai di semua query list + Policy `view()` untuk detail. Test wajib: user A tidak bisa GET data user B (IDOR) untuk setiap endpoint.

## 4. Autentikasi
- Password: bcrypt/argon2 (default Laravel), min 10 karakter, cek terhadap daftar bocor (`Password::uncompromised()`) .
- Login rate limit & lockout sementara: 5/menit per email+IP dan 20/jam per email (limiter `login`); log percobaan gagal.
- Session web: `secure`, `httponly`, `samesite=lax`; regenerate setelah login.
- 2FA TOTP (RFC 6238, tanpa dependency; `App\Domain\System\Support\Totp`) wajib untuk role di `hcms.security.two_factor_roles` (super_admin, hr_admin, payroll_officer, payroll_approver); user lain boleh mengaktifkan dari Profil.
  - Web: login → challenge (kode TOTP atau recovery code sekali pakai, throttle 5/menit); user wajib yang belum enrol dipaksa ke halaman setup (secret + URI otpauth, tanpa QR) oleh middleware `EnsureTwoFactorEnrolled`. Kode tidak bisa dipakai ulang dalam step yang sama (`two_factor_last_step`). Secret & recovery code terenkripsi.
  - API `POST /auth/login`: kirim `code` atau `recovery_code`; 422 `TWO_FACTOR_REQUIRED` / `TWO_FACTOR_INVALID`; user wajib belum enrol → 403 `TWO_FACTOR_SETUP_REQUIRED` (enrol via web).
  - Reset 2FA user lain oleh super_admin (tercatat di audit log, tidak untuk diri sendiri). `hcms.security.enforce_two_factor` (env `HCMS_ENFORCE_TWO_FACTOR`) hanya dimatikan di phpunit.xml.
- Karyawan berstatus INACTIVE/TERMINATED → user terkait otomatis dinonaktifkan (sesi & token dicabut).
- Token API: expiry (user 30 hari, integration sesuai setting), dapat di-revoke, abilities minimal.
- Reset password via email bertoken sekali pakai.

## 5. Supabase hardening (PENTING)
Supabase otomatis mengekspos schema `public` lewat Data API (PostgREST) dengan anon key. Karena kita **tidak** memakai Data API:
1. Jangan pernah menaruh `anon`/`service_role` key di frontend atau repo.
2. **Enable RLS di semua tabel tanpa policy** (deny-all bagi role `anon`/`authenticated`). Laravel konek sebagai user Postgres (owner/role khusus) yang tidak terkena RLS (owner bypass) — atau buat role app dengan `BYPASSRLS`.
   Migration helper: setiap `Schema::create` diikuti `DB::statement('ALTER TABLE x ENABLE ROW LEVEL SECURITY')`. Ada test yang memastikan semua tabel `public` RLS-enabled.
3. Alternatif lebih kuat: hapus `public` dari "Exposed schemas" di pengaturan API Supabase, atau pakai schema `hcms` yang tidak diekspos.
4. Storage bucket **private**; akses hanya via Laravel (S3 credentials di server) + signed URL berumur pendek.
5. Password DB kuat, rotasi berkala, batasi akses jaringan (Network Restrictions Supabase) ke IP server aplikasi bila memungkinkan.
6. Aktifkan backup harian/PITR sesuai plan.

## 6. OWASP checklist
| Ancaman | Kontrol |
|---|---|
| SQL injection | Eloquent/query builder binding; dilarang `DB::raw` dengan input user |
| XSS | Blade `{{ }}` escape; rich text pengumuman disanitasi (HTMLPurifier/allowlist); CSP header |
| CSRF | Middleware CSRF untuk web; API stateless token |
| IDOR/BOLA | Policy + scope di setiap endpoint; public_id UUID; 404 untuk data di luar scope |
| Mass assignment | `$fillable` eksplisit / gunakan DTO dari FormRequest `validated()` |
| Upload berbahaya | Validasi MIME & ekstensi, maks ukuran, nama random, simpan di luar web root (bucket private), tidak pernah dieksekusi |
| SSRF | Webhook URL divalidasi (https, bukan IP privat) |
| Brute force | Rate limit login & OTP |
| Data exposure | API Resource eksplisit (jangan `toArray()` model mentah); field sensitif (gaji, NIK) hanya untuk yang berhak |
| Logging rahasia | Jangan log password, token, NIK, rekening, payload foto |
| Security headers | HSTS, X-Content-Type-Options, X-Frame-Options/frame-ancestors, Referrer-Policy |
| Dependency | `composer audit` di CI |

## 7. Privasi (UU 27/2022 — Pelindungan Data Pribadi)
Data pribadi **spesifik/sensitif** dalam sistem: data kesehatan (surat sakit), biometrik (foto wajah untuk face recognition), data keuangan pribadi (gaji, rekening), data anak.
- Dasar pemrosesan & **consent** tercatat (terutama biometrik dan data kandidat).
- Minimisasi: simpan yang perlu saja. Foto absen: retensi default 90 hari lalu dihapus (konfigurable).
- Hak subjek data: karyawan bisa melihat data dirinya; permintaan koreksi via FR-EMP-07.
- Enkripsi at-rest kolom sensitif (aplikasi) + enkripsi disk (Supabase).
- Akses data sensitif tercatat di audit log.
- Kandidat ditolak: hapus/anonimisasi setelah retensi.
- Prosedur insiden kebocoran (notifikasi sesuai ketentuan UU PDP) — disusun bersama organisasi pengguna. **Jangan mengarang kebijakan internal perusahaan**; sediakan konfigurasi.

## 8. Audit log
Dicatat: login/logout, gagal login, CRUD karyawan, perubahan gaji, mutasi, semua aksi approval, payroll calculate/lock/publish, download slip oleh selain pemilik, perubahan role/permission, perubahan konfigurasi.
Tidak dicatat dalam plain text: password, token, NIK, rekening (masking: `****1234`).

### Token integrasi (Tahap 13B)
Token integrasi default-deny: middleware `token.scope` menolak (403 `TOKEN_ABILITY_DENIED`) endpoint tanpa `abilities:` eksplisit. Endpoint baca yang diizinkan: `employees.read` → GET /employees, /employees/{id}; `attendance.read` → GET /attendance/summary; `payroll.read` → GET /payroll/runs/{run}, /items. `leave.read` belum punya endpoint. Role `integration` memegang `employee.view`, `attendance.view`, `payroll.view` (dan melihat seluruh karyawan, dibatasi ability). Tidak ada endpoint tulis. Token user (`['*']`) tidak terpengaruh.
