# 07 — Database Design (PostgreSQL / Supabase)

## 1. Konvensi
- Nama tabel `snake_case` jamak; PK `id bigint generated always as identity` (atau `bigIncrements` Laravel). Kolom publik di API memakai `uuid` (`public_id uuid unique`) agar ID berurutan tidak bisa ditebak (mitigasi IDOR — tetap wajib authorization).
- Timestamp `timestamptz` (UTC). Tanggal bisnis (tanggal cuti, tanggal absen) `date`.
- Uang `bigint` (rupiah utuh). Persentase `numeric(7,4)`.
- Soft delete (`deleted_at`) untuk master & employee; **tidak** untuk transaksi payroll/approval (immutable).
- Enum disimpan `varchar` + CHECK constraint (lebih mudah dimigrasi daripada Postgres ENUM).
- Semua FK diberi index. Semua tabel diberi RLS enabled tanpa policy (deny-all untuk Data API Supabase) — lihat 09-SECURITY.
- Data sensitif (NIK KTP, no. rekening, NPWP) dienkripsi di level aplikasi (Laravel `encrypted` cast) + kolom hash terpisah bila perlu pencarian.

## 2. ERD inti

```mermaid
erDiagram
  USERS ||--o| EMPLOYEES : "login sebagai"
  EMPLOYEES ||--o{ EMPLOYEE_ASSIGNMENTS : ""
  POSITIONS ||--o{ EMPLOYEE_ASSIGNMENTS : ""
  ORG_UNITS ||--o{ POSITIONS : ""
  ORG_UNITS ||--o{ ORG_UNITS : parent
  POSITIONS ||--o{ POSITIONS : parent
  GRADES ||--o{ POSITIONS : ""
  EMPLOYEES ||--o{ FAMILY_MEMBERS : ""
  EMPLOYEES ||--o{ ATTENDANCES : ""
  WORK_LOCATIONS ||--o{ ATTENDANCES : ""
  WORK_SCHEDULES ||--o{ EMPLOYEES : ""
  EMPLOYEES ||--o{ LEAVE_REQUESTS : ""
  LEAVE_TYPES ||--o{ LEAVE_REQUESTS : ""
  EMPLOYEES ||--o{ LEAVE_BALANCES : ""
  EMPLOYEES ||--o{ PERMISSION_REQUESTS : ""
  EMPLOYEES ||--o{ OVERTIME_REQUESTS : ""
  EMPLOYEES ||--o{ BUSINESS_TRIPS : ""
  APPROVAL_FLOWS ||--o{ APPROVAL_FLOW_STEPS : ""
  APPROVAL_REQUESTS ||--o{ APPROVAL_ACTIONS : ""
  PAYROLL_PERIODS ||--o{ PAYROLL_RUNS : ""
  PAYROLL_RUNS ||--o{ PAYROLL_ITEMS : ""
  PAYROLL_ITEMS ||--o{ PAYROLL_ITEM_LINES : ""
  PAYROLL_COMPONENTS ||--o{ PAYROLL_ITEM_LINES : ""
  EMPLOYEES ||--o{ EMPLOYEE_SALARIES : ""
  EMPLOYEES ||--o{ DOCUMENTS : ""
```

## 3. Definisi tabel (kolom utama)

### Identitas & organisasi
| Tabel | Kolom penting |
|---|---|
| `users` | id, public_id, name, email (unique), password, is_active, last_login_at, two_factor_secret (enc, P1) |
| `company_settings` | key (unique), value jsonb — nama PT, logo, timezone, cutoff, modul aktif |
| `org_units` | id, parent_id, code (unique), name, level_name, head_position_id, effective_from, effective_to |
| `grades` | id, code, name, tukin_base_amount bigint |
| `positions` | id, org_unit_id, parent_position_id, grade_id, code, name, bod_level smallint NULL (0–4), is_structural, overtime_eligible |
| `employees` | id, public_id, user_id (unique, nullable), employee_number (unique), nik_ktp_enc, nik_ktp_hash, full_name, birth_place, birth_date, gender, religion, marital_status, ptkp_status, npwp_enc, bank_name, bank_account_enc, bpjs_kes_no, bpjs_tk_no, employment_type, join_date, permanent_date, end_date, status (ACTIVE/INACTIVE/TERMINATED), work_location_id, work_schedule_id, supervisor_override_id, deleted_at |
| `employee_assignments` | id, employee_id, position_id, type (DEFINITIF/PLT/PJS), is_primary, effective_from, effective_to, sk_document_id |
| `family_members` | id, employee_id, relation (SPOUSE/CHILD), name, birth_date, is_dependent, education_level, is_married, is_working |
| `employee_salaries` | id, employee_id, basic_salary bigint, effective_from, reason — riwayat gaji pokok |

### Absensi
| Tabel | Kolom penting |
|---|---|
| `work_locations` | id, name, latitude numeric(9,6), longitude numeric(9,6), radius_m int, timezone |
| `work_schedules` | id, name, work_days smallint[] (1–7), start_time, end_time, late_tolerance_min |
| `holidays` | id, date (unique), name, type (NATIONAL/COLLECTIVE_LEAVE/COMPANY) |
| `attendances` | id, employee_id, date, check_in_at, check_out_at, check_in_lat/lng/accuracy, check_out_lat/lng/accuracy, location_status, check_in_photo_path, check_out_photo_path, status, late_minutes, early_leave_minutes, notes, source (WEB/API/MACHINE). **UNIQUE(employee_id, date)** |
| `attendance_corrections` | id, attendance_id/employee_id, date, requested_in, requested_out, reason, status |

### Cuti, izin, lembur, dinas
| Tabel | Kolom penting |
|---|---|
| `leave_types` | id, code, name, annual_quota, deducts_balance, requires_attachment_after_days, is_paid, max_days_per_request |
| `leave_balances` | id, employee_id, leave_type_id, year, entitled, carried_over, used, reserved, expires_at. UNIQUE(employee_id, leave_type_id, year). CHECK(used+reserved ≤ entitled+carried_over) |
| `leave_requests` | id, public_id, employee_id, leave_type_id, start_date, end_date, days, reason, attachment_path, status |
| `permission_requests` | id, public_id, employee_id, type, date, start_time, end_time, destination, reason, status |
| `overtime_requests` | id, public_id, employee_id, date, planned_start, planned_end, actual_minutes, reason, is_holiday, status |
| `business_trips` | id, public_id, requester_id, destination, is_overseas, purpose, depart_date, return_date, total_budget bigint, advance_amount, realized_amount, status |
| `business_trip_participants` | business_trip_id, employee_id |
| `business_trip_costs` | id, business_trip_id, category, planned_amount, actual_amount, receipt_path |

### Approval
| Tabel | Kolom penting |
|---|---|
| `approval_flows` | id, request_type (unique aktif), name, is_active, escalation_enabled |
| `approval_flow_steps` | id, flow_id, sequence, name, approver_type, approver_value, condition jsonb, sla_hours |
| `approval_requests` | id, approvable_type, approvable_id (UNIQUE pair), flow_id, requester_id, status, current_step_sequence, current_approver_id, current_role, submitted_at, completed_at |
| `approval_actions` | id, approval_request_id, step_sequence, actor_id, on_behalf_of_id, action, note, created_at — append-only |
| `approval_delegations` | id, delegator_id, delegatee_id, request_type NULL, start_date, end_date |

Index penting: `approval_requests(current_approver_id, status)`, `approval_requests(current_role, status)`.

### Payroll
| Tabel | Kolom penting |
|---|---|
| `payroll_components` | id, code (unique), name, kind (EARNING/DEDUCTION/EMPLOYER), is_taxable, calculator_class, sort_order, is_active |
| `payroll_settings` | id, key, value jsonb, effective_from — tarif BPJS, batas upah, tarif anak/pendidikan, bulan bayar T_DIK |
| `tax_ter_rates` | id, category (A/B/C), min_income, max_income, rate numeric(7,4), effective_from |
| `tax_progressive_rates` | id, min_pkp, max_pkp, rate, effective_from |
| `ptkp_amounts` | id, status, amount, effective_from |
| `overtime_rules` | id, day_type, hour_from, hour_to, multiplier, effective_from |
| `payroll_periods` | id, year, month, start_date, end_date, cutoff_start, cutoff_end. UNIQUE(year, month) |
| `payroll_runs` | id, period_id, type (REGULAR/THR/OFFCYCLE), status, calculated_at, locked_by, locked_at, published_at, progress |
| `payroll_items` | id, run_id, employee_id, gross, total_deduction, take_home_pay, pph21, calculation_snapshot jsonb, payslip_path. UNIQUE(run_id, employee_id) |
| `payroll_item_lines` | id, payroll_item_id, component_id, amount bigint, quantity numeric, note |
| `payroll_adjustments` | id, employee_id, target_period_id, component_id, amount, reason, created_by |
| `annual_allowance_payments` | employee_id, year, component_id, payroll_item_id. UNIQUE(employee_id, year, component_id) — guard T_DIK 1×/tahun |
| `employee_loans` | id, employee_id, principal, installment, remaining, start_period_id |

### Kinerja, rekrutmen, pelatihan, dokumen, pengumuman
| Tabel | Kolom penting |
|---|---|
| `performance_periods` | id, name, start_date, end_date, status |
| `performance_reviews` | id, period_id, employee_id, reviewer_id, self_score, manager_score, final_score, category, status |
| `kpi_items` | id, review_id, name, weight, target, actual, unit, polarity, score |
| `job_requisitions` | id, org_unit_id, position_id, quantity, reason, status |
| `job_postings` | id, requisition_id, title, description, is_public, open_date, close_date |
| `candidates` | id, name, email, phone, cv_path, consent_at, retention_until |
| `applications` | id, posting_id, candidate_id, stage, status, notes |
| `onboarding_tasks` | id, employee_id, title, assignee_id, due_date, done_at |
| `trainings` | id, title, provider, type, start_date, end_date, quota, cost |
| `training_participants` | training_id, employee_id, status, score, certificate_document_id |
| `certifications` | id, employee_id, name, issuer, number, issued_at, expires_at, document_id |
| `documents` | id, public_id, employee_id, category, title, number, issued_at, expires_at, path, mime, size, uploaded_by |
| `announcements` | id, title, body_html (sanitized), audience jsonb, is_pinned, publish_at, expire_at, created_by |
| `announcement_reads` | announcement_id, user_id, read_at |

### Sistem
`roles`, `permissions`, `model_has_roles`… (spatie), `activity_log` (spatie), `notifications` (Laravel), `jobs`, `failed_jobs`, `personal_access_tokens`.

## 4. Strategi migrasi
- Semua perubahan skema via migration Laravel; **tidak** lewat dashboard Supabase (agar bisa direview & reproducible).
- Perubahan pada tabel besar (attendances, payroll_item_lines): expand → backfill → contract; index dibuat `CONCURRENTLY` (migration tanpa transaksi).
- Seeder wajib: roles & permissions, leave_types, payroll_components, tax tables, approval_flows default, company_settings demo.

## 5. Estimasi volume (5.000 karyawan)
| Tabel | Pertumbuhan |
|---|---|
| attendances | ~1,2 jt baris/tahun |
| payroll_item_lines | ~15 baris × 5.000 × 12 ≈ 900 rb/tahun |
| activity_log | tinggi — kebijakan retensi (misal arsip > 2 tahun) |
Semua masih aman untuk Postgres tunggal dengan index yang tepat; partisi belum perlu.
