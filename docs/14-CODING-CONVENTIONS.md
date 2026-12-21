# 14 — Coding Conventions & Definition of Done

## 1. PHP / Laravel
- PHP 8.3, `declare(strict_types=1);` di file baru.
- Format: **Laravel Pint** (preset laravel). Static analysis: **Larastan** level 6+ (naikkan bertahap).
- Controller tipis: `FormRequest` → `Service/Action` → `Resource`/view. Tidak ada query bisnis di controller/Blade/Livewire.
- Logika bisnis di `app/Domain/<Modul>/Services` atau `Actions` (satu action = satu use case, misal `SubmitLeaveRequest`).
- Model: `$fillable` eksplisit, casts (`encrypted`, `date`, `immutable_datetime`), relasi bertipe.
- Uang: `int` rupiah; jangan `float`. Helper `Money::format()` untuk tampilan.
- Tanggal: `CarbonImmutable`; simpan UTC; konversi ke timezone tampilan di presentation layer.
- Enum PHP (`enum LeaveStatus: string`) untuk status; tidak memakai string literal tersebar.
- Transaksi DB untuk operasi multi-tabel; `lockForUpdate()` untuk saldo, approval, absensi harian.
- Event untuk efek samping lintas modul (notifikasi), bukan panggilan langsung berantai.
- Exception domain (`DomainException` turunan dengan `code` string) → di-render handler jadi format error API standar.
- Tidak ada `dd()`, `dump()`, `var_dump` di commit.

## 2. Penamaan
| Hal | Contoh |
|---|---|
| Model | `LeaveRequest` |
| Tabel | `leave_requests` |
| Action | `ApproveRequest`, `CalculatePayrollRun` |
| Service | `ApprovalService`, `SupervisorResolver` |
| Route API | `/api/v1/leave-requests` (kebab, jamak) |
| Route name | `api.v1.leave-requests.store` |
| Permission | `leave.manage` |
| Error code | `LEAVE_BALANCE_INSUFFICIENT` |
| Test | `it('rejects check-in outside geofence')` |

## 3. Frontend (Blade/Livewire/Tailwind)
- Komponen UI di `resources/views/components/ui`; jangan duplikasi markup tombol/input.
- Livewire component memanggil Action/Service yang sama dengan API.
- Semua teks lewat `__()` (siap i18n), file `lang/id`.
- Ikuti 16-DESIGN-SYSTEM.

## 4. Git
- Branch: `main` (selalu deployable), `feat/<modul>-<ringkas>`, `fix/<ringkas>`, `chore/...`.
- Commit: Conventional Commits — `feat(leave): reserve balance on submit`.
- PR kecil (< ±400 baris perubahan non-generated), satu tujuan, deskripsi: apa, kenapa, cara test, risiko.
- Tidak commit `.env`, kredensial, dump database, data karyawan asli.

## 5. Definition of Done
- [ ] Acceptance criteria terpenuhi
- [ ] Test (unit/feature) ditambahkan & hijau; regression test untuk bug
- [ ] Authorization (policy + scope) dicek & dites (minimal 1 test 403/404)
- [ ] Validasi input di FormRequest
- [ ] Pint & Larastan bersih
- [ ] Migration reversible atau dijelaskan
- [ ] Audit log untuk aksi sensitif
- [ ] Dokumentasi diperbarui jika kontrak API/aturan bisnis berubah (docs/ & ADR)
- [ ] Diff direview (diri sendiri / AI reviewer) — tidak ada perubahan di luar scope
