# 08 — REST API Specification (v1)

Base URL: `https://{host}/api/v1` · Format: JSON · Auth: `Authorization: Bearer <token>` (Sanctum)
Dokumentasi interaktif: `/docs/api` (Scramble, generate dari FormRequest & Resource — sumber kebenaran adalah kode).

## 1. Konvensi
- ID di URL = `public_id` (UUID).
- Pagination: `?page=1&per_page=20` (maks 100). Response menyertakan `meta` & `links`.
- Filter: `?filter[status]=PENDING&filter[date_from]=2026-01-01`. Sort: `?sort=-created_at`.
- Tanggal `YYYY-MM-DD`, waktu ISO 8601 dengan offset (`2026-12-21T08:01:00+07:00`).
- Uang: integer rupiah (`"amount": 7500000`).
- Header `Idempotency-Key` didukung untuk POST yang membuat transaksi (check-in, submit pengajuan) — key disimpan 24 jam.

### Response sukses
```json
{ "data": { ... }, "meta": { ... } }
```
### Response error
```json
{
  "error": {
    "code": "LEAVE_BALANCE_INSUFFICIENT",
    "message": "Saldo cuti tidak mencukupi.",
    "details": { "available": 2, "requested": 3 }
  }
}
```
| HTTP | Kapan |
|---|---|
| 400 | Request malformed |
| 401 | Token tidak valid |
| 403 | Tidak berhak (policy) |
| 404 | Tidak ada **atau tidak berhak melihat** (hindari bocor keberadaan data) |
| 409 | Konflik state (approve 2×, payroll locked, sudah check-in) |
| 422 | Validasi gagal (`details` = error per field) |
| 429 | Rate limit |
| 500 | Error server (tanpa stack trace di produksi; ada `request_id`) |

## 2. Auth
| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/auth/login` | email, password, device_name → token (rate limit 5/menit/IP+email) |
| POST | `/auth/logout` | revoke token saat ini |
| GET | `/me` | profil user, employee, roles, permissions |
| POST | `/integration-tokens` | (admin) buat token service account dengan abilities |

## 3. Endpoint per modul

### Employee & Organization
| Method | Endpoint | Permission |
|---|---|---|
| GET | `/employees` | employee.view (scope data) |
| POST | `/employees` | employee.create |
| GET | `/employees/{id}` | employee.view / self |
| PATCH | `/employees/{id}` | employee.update |
| POST | `/employees/import` | employee.import — CSV ≤ 2 MB / 5.000 baris, **sinkron** all-or-nothing: `201 {data:{created}}` atau `422 IMPORT_INVALID` dengan `details.rows[]` (row, column, message). Template: `GET /employees/import/template` |
| GET | `/employees/{id}/family` · POST · PATCH | employee.update / self-request |
| GET | `/employees/{id}/assignments` | view (self/scope) — riwayat jabatan |
| POST | `/employees/{id}/assignments` | employee.mutate (mutasi/promosi); `409 POSITION_ALREADY_FILLED` |
| GET · POST | `/employees/{id}/salaries` | employee.update (HR) — riwayat gaji pokok (effective date) |
| GET | `/org-units?tree=1` · POST · PATCH | org.view / org.manage |
| GET | `/positions` · POST · PATCH | org.manage |
| GET | `/employees/{id}/supervisor` | — (hasil resolver) |

### Attendance
| Method | Endpoint | Body/Catatan |
|---|---|---|
| POST | `/attendance/check-in` | multipart: latitude, longitude, accuracy, photo, note? |
| POST | `/attendance/check-out` | sama |
| GET | `/attendance/today` | status hari ini milik sendiri |
| GET | `/attendance?employee_id=&month=2026-12` | rekap (scope) |
| POST | `/attendance-corrections` | date, requested_in, requested_out, reason |
| GET | `/attendance/summary?month=&org_unit_id=` | rekap unit |
| GET/POST | `/holidays` | GET semua karyawan (`?year=`), POST HR |
| GET/POST/PATCH | `/work-locations`, `/work-locations/{id}` | HR (`attendance.manage`); master tanpa `public_id` → `id` integer |
| GET/POST/PATCH | `/work-schedules`, `/work-schedules/{id}` | HR; `work_days` ISO 1–7, `end_time < start_time` = shift malam |

Catatan Tahap 4:
- `requested_in`/`requested_out` koreksi = jam lokal `HH:MM` (timezone lokasi kerja), minimal satu; pulang ≤ masuk = keesokan hari. Koreksi PENDING ganda di tanggal sama → `409 CORRECTION_ALREADY_PENDING`.
- `GET /attendance?employee_id=` karyawan lain butuh `attendance.view` + dalam scope, selain itu 404. `org_unit_id` di rekap = **kode** unit (konsisten dengan filter karyawan).
- Foto absen tidak pernah berupa URL publik; diunduh lewat route web ber-otorisasi `GET /attendance/{id}/photo/{in|out}`.

Contoh response check-in `201`:
```json
{ "data": { "id": "9b1e…", "date": "2026-12-21", "check_in_at": "2026-12-21T07:58:12+07:00",
  "location_status": "INSIDE_AREA", "distance_m": 42, "status": "HADIR" } }
```

### Leave
| Method | Endpoint | Catatan |
|---|---|---|
| GET | `/leave-types` | |
| GET | `/leave-balances?year=2026` | milik sendiri / employee_id (HR) |
| GET | `/leave-requests` | milik sendiri / tim (scope) |
| POST | `/leave-requests` | leave_type_id, start_date, end_date, reason, attachment? → status PENDING |
| GET | `/leave-requests/{id}` | termasuk riwayat approval |
| POST | `/leave-requests/{id}/cancel` | |

Request:
```json
{ "leave_type_id": "c1…", "start_date": "2027-01-05", "end_date": "2027-01-07", "reason": "Acara keluarga" }
```

### Permission, Overtime, Business Trip
| Method | Endpoint |
|---|---|
| GET/POST | `/permission-requests`, GET `/permission-requests/{id}`, POST `/{id}/cancel` |
| GET/POST | `/overtime-requests`, GET `/{id}`, POST `/{id}/cancel` |
| GET/POST | `/business-trips`, GET/PATCH `/{id}`, POST `/{id}/submit`, POST `/{id}/realization` |

### Approval (inbox approver)
| Method | Endpoint | Catatan |
|---|---|---|
| GET | `/approvals/inbox?type=LEAVE` | yang menunggu saya (termasuk delegasi & role) |
| GET | `/approvals/{id}` | detail + approvable (`type`, `requester_name`, `context`) + riwayat `actions` + `can_act`; bukan partisipan → 404 |
| POST | `/approvals/{id}/approve` | note?, step? |
| POST | `/approvals/{id}/reject` | note (wajib), step? |
| POST | `/approvals/{id}/return` | note (wajib), step? |
| POST | `/approvals/{id}/resubmit` | pemohon; RETURNED → PENDING |
| POST | `/approvals/{id}/cancel` | pemohon; note?. PENDING/RETURNED → CANCELLED, APPROVED → CANCEL_PENDING |
| GET/POST/DELETE | `/approval-delegations` | POST: `delegatee_id` (public_id user aktif ≠ diri), `request_type?`, `start_date ≥ hari ini`, `end_date ≥ start_date`; overlap delegator+jenis → 422. DELETE hanya delegator & belum lewat |
| GET/PUT | `/approval-flows/{type}` | admin (`approval.flow.manage`). PUT `{name?, steps:[{sequence, name, approver_type, approver_value, condition?, sla_hours?}]}` mengganti semua step; USER → `approver_value` = public_id user |

`step` = `current_step.sequence` yang dilihat approver; bila sudah berubah (klik ganda / approver lain lebih dulu) → `409 APPROVAL_ALREADY_PROCESSED`.
`condition`: `{"field","op","value"}` dengan op `> >= < <= == in`, atau `{"any":[...]}` / `{"all":[...]}` bersarang (maks 5 tingkat).

### Payroll
| Method | Endpoint | Permission |
|---|---|---|
| GET/POST | `/payroll/periods` | payroll.manage |
| POST | `/payroll/runs` | period_id, type |
| POST | `/payroll/runs/{id}/calculate` | async → 202 |
| GET | `/payroll/runs/{id}` | status & progress |
| GET | `/payroll/runs/{id}/items` | rincian |
| POST | `/payroll/runs/{id}/review` · `/lock` · `/publish` | sesuai state |
| GET | `/payroll/runs/{id}/export?format=xlsx\|bank_csv` | payroll.export |
| GET | `/payslips` | milik sendiri (PUBLISHED saja) |
| GET | `/payslips/{id}/download` | → 302 ke signed URL 5 menit |
| GET/POST | `/payroll/components`, `/payroll/settings`, `/payroll/adjustments` | payroll.configure |

### Performance, Recruitment, Training, Document, Announcement
| Modul | Endpoint utama |
|---|---|
| Performance | `/performance/periods`, `/performance/reviews`, `/performance/reviews/{id}/self-assess`, `/manager-assess`, `/finalize` |
| Recruitment | `/job-requisitions`, `/job-postings`, publik: `GET /public/jobs`, `POST /public/jobs/{id}/apply` (rate limit, captcha), `/applications/{id}/stage`, `/applications/{id}/hire` |
| Training | `/trainings`, `/trainings/{id}/register`, `/certifications` |
| Document | `/employees/{id}/documents` (GET/POST), `/documents/{id}/download`, DELETE |
| Announcement | `/announcements` (GET/POST/PATCH), `/announcements/{id}/read` |

## 4. Rate limit
| Grup | Limit |
|---|---|
| Login | 5/menit per IP+email |
| User token | 120/menit |
| Integration token | 600/menit (konfigurable per token) |
| Public apply | 5/jam per IP |

## 5. Versioning
- Breaking change → `/api/v2`; v1 dipertahankan minimal 6 bulan dengan header `Deprecation` & `Sunset`.
- Penambahan field = non-breaking.

## 6. Webhook (P2)
`POST` ke URL terdaftar, header `X-HCMS-Signature: sha256=<hmac>`, retry exponential 5×. Event: `employee.created`, `leave.approved`, `payroll.published`, `attendance.daily_closed`.
