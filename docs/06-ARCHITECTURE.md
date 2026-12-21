# 06 — System Architecture

## 1. Ringkasan
**Modular monolith Laravel** + PostgreSQL di Supabase. Satu codebase melayani:
- **Web UI** (Blade + Livewire 3, Tailwind) untuk semua user internal.
- **REST API `/api/v1`** (Sanctum) untuk integrasi & kemungkinan mobile app nanti.

Business logic **hanya di Service/Action layer**, dipanggil oleh controller web maupun API → satu sumber logika (lihat ADR-0001).

Kenapa bukan microservices: 1 developer, 1 database, domain saling terkait erat (payroll butuh absen, cuti, KPI). Microservices menambah biaya operasional tanpa manfaat di skala ini.

## 2. Diagram konteks

```mermaid
flowchart LR
  U[Karyawan/Atasan/HR<br/>browser desktop & HP] -->|HTTPS| APP
  C[Kandidat<br/>halaman karir] -->|HTTPS| APP
  EXT[Sistem eksternal<br/>ERP / BI / mesin absen] -->|REST API + token| APP
  subgraph APP[Laravel App]
    WEB[Web: Blade + Livewire]
    API[API v1: Sanctum]
    SVC[Domain Services]
    Q[Queue worker]
    SCH[Scheduler]
    WEB --> SVC
    API --> SVC
    Q --> SVC
    SCH --> SVC
  end
  SVC -->|pgsql| DB[(Supabase Postgres)]
  SVC -->|S3 API| ST[(Supabase Storage<br/>private buckets)]
  Q -->|SMTP| MAIL[Email provider]
```

## 3. Komponen Supabase yang dipakai
| Fitur Supabase | Dipakai? | Catatan |
|---|---|---|
| Postgres | ✅ | Koneksi langsung Laravel driver `pgsql` |
| Storage | ✅ | Via S3-compatible endpoint + Flysystem S3 driver Laravel |
| Auth | ❌ | Pakai auth Laravel (Sanctum/session) — 1 sistem auth, RBAC di Laravel (ADR-0002) |
| Data API (PostgREST) / Realtime | ❌ | Dimatikan/dibatasi; semua akses lewat Laravel (lihat 09-SECURITY) |
| Edge Functions | ❌ | Tidak perlu |

Koneksi DB:
- Gunakan **Session pooler (port 5432)** atau direct connection untuk app server persisten.
- Jika memakai **Transaction pooler (port 6543)** (misal serverless): set `PDO::ATTR_EMULATE_PREPARES => true` karena prepared statement server-side tidak didukung mode transaction.
- `sslmode=require`.

## 4. Struktur folder (modular per domain)

```
app/
  Domain/
    Employee/      Models, Services, Actions, Policies, Events
    Organization/
    Attendance/
    Leave/
    Permission/
    Overtime/
    BusinessTrip/
    Payroll/       Calculators/ (BasicSalary, ChildAllowance, EducationAllowance, Overtime, Bpjs, Pph21Ter...)
    Approval/      ApprovalService, Contracts/Approvable, Resolvers/
    Performance/
    Recruitment/
    Training/
    Document/
    Announcement/
  Http/
    Controllers/Web/...      (tipis: validasi via FormRequest → panggil Service → view)
    Controllers/Api/V1/...   (tipis: FormRequest → Service → JsonResource)
    Requests/
    Resources/               (API Resource = kontrak output)
  Livewire/
  Support/                   (Money, WorkdayCalendar, Geo)
database/migrations, seeders (CompanySeeder, RoleSeeder, TaxTerSeeder, ...)
routes/web.php, routes/api.php
config/hcms.php              (white-label: nama perusahaan, logo, timezone default, fitur on/off)
```

Aturan dependency: `Http → Domain`, `Domain/X → Domain/Approval|Organization|Employee` boleh; modul lain berkomunikasi via **Service publik atau Event**, bukan akses model internal modul lain secara langsung. (Dipaksakan lewat code review; Deptrac opsional.)

## 5. Alur request (contoh check-in)
```mermaid
sequenceDiagram
  participant B as Browser HP
  participant C as AttendanceController (API)
  participant R as CheckInRequest
  participant S as AttendanceService
  participant G as Geofence
  participant ST as Storage
  participant DB as Postgres
  B->>C: POST /api/v1/attendance/check-in {lat,lng,accuracy,photo}
  C->>R: validasi (lat/lng range, foto ≤ 2MB jpg/png)
  C->>S: checkIn(employee, data)
  S->>DB: lock attendance hari ini (FOR UPDATE)
  S->>G: jarak ke lokasi kerja (haversine)
  S->>ST: simpan foto (private)
  S->>DB: insert attendance (server time, status)
  S-->>C: Attendance
  C-->>B: 201 {status, time, location_status}
```

## 6. Background processing
| Job | Trigger | Catatan |
|---|---|---|
| `CalculatePayrollRun` | HR klik calculate | Chunk per 200 karyawan; progress di `payroll_runs` |
| `GeneratePayslipPdf` | Publish | Per karyawan, retry 3× |
| `SendNotification` | Event approval | Email via queue |
| `MarkDailyAbsence` | Scheduler 23:55 | Tandai ALPHA |
| `EscalateApprovals` | Scheduler tiap jam | SLA |
| `DocumentExpiryReminder` | Scheduler harian | Kontrak/sertifikat |
| `AccrueLeaveBalance` | Scheduler harian/tahunan | Saldo cuti |

Queue driver: `database` (cukup untuk skala ini, tanpa Redis). Upgrade ke Redis jika antrian > ribuan job/menit.

## 7. Dependensi (minimal)
| Package | Fungsi |
|---|---|
| laravel/sanctum | Auth API & SPA |
| livewire/livewire | UI interaktif |
| spatie/laravel-permission | Role & permission |
| spatie/laravel-activitylog | Audit log |
| barryvdh/laravel-dompdf | Slip gaji PDF |
| league/flysystem-aws-s3-v3 | Supabase Storage (S3) |
| dedoc/scramble | OpenAPI docs otomatis |
| maatwebsite/excel (atau openspout) | Import/export Excel |
| pestphp/pest | Testing |

Tambah dependency baru hanya dengan alasan tertulis di PR.

## 8. White-label
- `config/hcms.php` + tabel `company_settings`: nama PT, alamat, logo, warna primer, NPWP perusahaan, timezone, cut-off payroll, aktif/nonaktif modul.
- Tidak ada string "Dirgantara" di kode; hanya di seeder demo (`DemoCompanySeeder`).
- Single-tenant per deployment (ADR-0004).
