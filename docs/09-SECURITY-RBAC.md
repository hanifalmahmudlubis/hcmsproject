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

## 9. Keamanan — matriks kontrol → test
Hasil pengujian T2 (otomatis + pentest hidup). Path test relatif ke `tests/Feature/`; `Sec` = `Security/SecurityAcceptanceTest.php`. Status: ✅ diuji · 🟨 sebagian · ❌ belum ada kontrol/test · ⏸ belum dibangun.

| Kontrol (docs/09) | Status | Bukti |
|---|---|---|
| §3 Scope Employee = diri sendiri; Manager = subtree; HR = semua | ✅ | `Employee/VisibleToScopeTest.php` (employee/manager/HR, unit lain, penugasan berakhir) |
| §3 Data di luar scope → 404 (IDOR/BOLA) di tiap resource ber-ID | ✅ | `System/HardeningTest.php` dataset "404 to employee A for resources of B"; `Employee/EmployeeApiTest.php` "404 for employees outside scope"; `Document/DocumentTest.php` "cross-employee is 404"; `Recruitment/RecruitmentTest.php` |
| §3 HR per site (`hr_scope_unit_id`) | ⏸ | Belum ada kolom; `shortcut:` di `Employee::scopeVisibleTo` |
| §3 Slip BOD hanya `payroll_approver` | ✅ | `System/HardeningTest.php` "shows BOD payslips only to payroll approvers" |
| §3 Super admin tanpa akses gaji | ✅ | `Foundation/RbacAndNavigationTest.php`; `Sec` "keeps super admin out of payroll" |
| §2 Employee ditolak di semua layar/endpoint HR, payroll, settings, rekrutmen | ✅ | `Sec` "forbids a plain employee on every HR, payroll…" (sweep rute asli) |
| §2 Semua rute butuh login (web redirect, API 401) | ✅ | `Sec` "requires authentication on every route…" (sweep ±350 rute) |
| §4 Password min 10 + huruf + angka (+ uncompromised di produksi) | 🟨 | `Sec` "enforces the password policy". Aturan terpasang di `Password::defaults`, tetapi belum ada alur ganti/reset password yang memakainya |
| §4 Reset password via email bertoken sekali pakai | ⏸ | Belum ada route/flow |
| §4 Rate limit login 5/menit + 20/jam per email; log gagal | ✅ | `Foundation/WebAuthTest.php` "rate limits login attempts to 5 per minute"; `Auth/TwoFactorTest.php` "lockout per email 20/jam walau IP berganti"; `System/SecurityTest.php` "rate limits API login (429)"; `Sec` "never writes passwords or tokens…" |
| §4 Pesan login generik (tanpa enumerasi user) | 🟨 | `Foundation/WebAuthTest.php` "generic message"; `Sec` (pesan identik). Selisih waktu respons (hash dilewati untuk email tak dikenal) belum ditutup — lihat temuan Low |
| §4 Session httponly + samesite lax, regenerate setelah login | ✅ | `Sec` "uses safe session cookie settings"; `Foundation/WebAuthTest.php` "regenerates session". Flag `secure` bergantung `SESSION_SECURE_COOKIE` (wajib diset di produksi) |
| §4 2FA TOTP: wajib untuk 4 role, challenge, recovery code, anti-replay, throttle, reset | ✅ | `Auth/TwoFactorTest.php` (9 test) + `Sec` "requires 2FA for exactly the roles" |
| §4 Karyawan INACTIVE/TERMINATED → user nonaktif, sesi & token dicabut | ✅ | `Auth/TwoFactorTest.php` "TERMINATED/INACTIVE menonaktifkan user"; `System/HardeningTest.php` "kills remember me…", "logs out an inactive user"; `System/UserAccessTest.php` |
| §4 Token API: expiry, revoke, abilities minimal | ✅ | `System/IntegrationTokenTest.php`; `System/IntegrationAbilityTest.php` (default-deny `token.scope`, tanpa endpoint tulis); `Foundation/ApiAuthTest.php` "revokes the token on logout" |
| §5 RLS semua tabel `public` (TC-SEC-02) | ✅ | `Foundation/DatabaseSecurityTest.php` (`pg_class.relrowsecurity`) |
| §5 Storage privat + signed URL ≤ 5 menit | ✅ | `Document/DocumentTest.php` "downloads via a 5-minute signed URL; tampered or expired"; `Payroll/PayrollPublishTest.php` E2E #5 |
| §6 SQL injection | ✅ | `Sec` "does not 500 on SQL injection strings" (semua GET API ber-filter) |
| §6 XSS: rich text disanitasi, Blade escape | ✅ | `Announcement/AnnouncementTest.php` "sanitizes XSS vectors"; pentest hidup: reason/tujuan/judul `<script>` ter-escape di semua halaman |
| §6 CSRF web | ✅ | `Sec` "refuses form posts without a CSRF token" (middleware dipaksa aktif; tanpa pengecualian; semua rute tulis di grup `web`) |
| §6 Mass assignment | ✅ | `Sec` "ignores mass-assigned owner/status/days fields" + "no model is fully unguarded" |
| §6 Upload berbahaya (.php→.jpg, MIME isi, ukuran, nama random, privat) | ✅ | `System/HardeningTest.php` "rejects a .php renamed to .jpg on upload endpoints"; `Document/DocumentTest.php`; `Recruitment/RecruitmentTest.php` "rejects bots and bad uploads"; `Sec` "rejects path traversal" |
| §6 SSRF webhook | ⏸ | Tidak ada fitur webhook |
| §6 Brute force login & OTP | ✅ | `Foundation/WebAuthTest.php`; `Auth/TwoFactorTest.php` "challenge di-throttle 5/menit"; `Recruitment/RecruitmentTest.php` "throttles public applications" |
| §6 Data exposure: Resource eksplisit, tanpa NIK/NPWP/rekening di list | ✅ | `Employee/EmployeeApiTest.php` "no sensitive fields", "detail masked"; `Sec` "stores NIK, NPWP and bank account encrypted" |
| §6 Enkripsi kolom sensitif at-rest (NIK/NPWP/rekening) | ✅ | `Sec` "stores NIK, NPWP and bank account encrypted at rest"; `Employee/EmployeeApiTest.php` "encrypted NIK" |
| §6 Tidak ada rahasia di log | ✅ | `Sec` "never writes passwords or tokens to the audit log"; `System/AuditLogTest.php` "masks nested old/attributes values" |
| §6 Security headers | 🟨 | `System/HardeningTest.php`; `Sec` "full set of security headers" (X-Frame, nosniff, Referrer-Policy, HSTS saat HTTPS). **CSP belum dipasang** (disengaja, lihat komentar `SecurityHeaders`) |
| §6 `composer audit` di CI | ✅ | `.github/workflows/ci.yml` (langkah "Composer audit") |
| §7 Consent kandidat + anonimisasi setelah retensi | ✅ | `Recruitment/RecruitmentTest.php` "anonymizes candidates past retention" |
| §7 Retensi foto absen 90 hari lalu dihapus | ❌ | Belum ada command/jadwal penghapusan foto absensi |
| §8 Audit log: login/gagal login, perubahan sensitif, approval, payroll, role, token | ✅ | `System/AuditLogTest.php`, `System/UserAccessTest.php` ("audits the change"), `System/IntegrationTokenTest.php`, `Employee/EmployeeApiTest.php` ("logs sensitive field changes without values"), `Acceptance/AuditAcceptanceTest.php` |
| Redirect login tidak mengikuti parameter (open redirect) | ✅ | `Sec` "does not follow redirect parameters on login" |
| Regresi: `GET /payroll/periods` 500 saat periode sudah punya run | ✅ | `Sec` "lists payroll periods that already have runs" |
