# 03 — Struktur Organisasi & Sistem Level BOD

## 1. Konsep level

"BOD-n" = jarak level jabatan dari Board of Directors (Direksi). Dipakai untuk: approval, kelayakan lembur, tarif dinas, grade tunjangan.

| Kode | `bod_level` | Contoh jabatan (asumsi, konfigurable) | Contoh unit dipimpin |
|---|---|---|---|
| BOD | 0 | Direktur Utama, Direktur | Direktorat |
| BOD-1 | 1 | General Manager / Kepala Divisi | Divisi |
| BOD-2 | 2 | Manager / Kepala Departemen | Departemen |
| BOD-3 | 3 | Asisten Manager / Supervisor | Bagian |
| BOD-4 | 4 | Kepala Seksi / Koordinator | Seksi |
| Non-struktural | `null` | Staf / Pelaksana / Engineer | — |

> Asumsi A1 di PRD. Nama jabatan per level **disimpan di tabel**, bukan hardcode, sehingga perusahaan lain bisa memakai label berbeda.

## 2. Model data (ringkas)

- `org_units` — tree (`parent_id`). Contoh: Direktorat Produksi → Divisi Aerostructure → Departemen Machining.
- `positions` — jabatan. `org_unit_id`, `bod_level`, `parent_position_id` (jabatan atasan), `is_structural`.
- `employee_assignments` — siapa menjabat apa, kapan (`effective_from`, `effective_to`, `type`: DEFINITIF/PLT/PJS).

Atasan **diturunkan dari jabatan**, bukan disimpan di karyawan. Alasannya: saat pejabat berganti, semua bawahan otomatis mengikuti tanpa update massal.

```mermaid
erDiagram
  ORG_UNITS ||--o{ ORG_UNITS : parent
  ORG_UNITS ||--o{ POSITIONS : has
  POSITIONS ||--o{ POSITIONS : reports_to
  POSITIONS ||--o{ EMPLOYEE_ASSIGNMENTS : filled_by
  EMPLOYEES ||--o{ EMPLOYEE_ASSIGNMENTS : holds
```

## 3. Aturan mencari atasan

```
atasanLangsung(employee, date):
  pos = jabatan aktif employee pada date
  p = pos.parent_position
  loop:
    if p == null: return null            # puncak (Dirut)
    holder = pemegang p pada date (DEFINITIF, lalu PLT/PJS)
    if holder != null and holder != employee: return holder
    p = p.parent_position               # jabatan kosong → naik satu level

atasanPadaLevel(employee, n, date):
  naik lewat parent_position sampai bod_level == n, kembalikan pemegangnya
  (jika kosong → naik lagi)
```

Edge case:
| Kasus | Perilaku |
|---|---|
| Jabatan atasan kosong | Naik ke level berikutnya |
| Atasan = diri sendiri (rangkap Plt) | Lewati, naik |
| Pemohon BOD (Direktur) | Atasan = Dirut; Dirut → approval oleh role khusus (misal Komisaris/Sekretaris Perusahaan) atau auto-approve konfigurable |
| Karyawan punya 2 jabatan (rangkap) | Jabatan utama (`is_primary`) dipakai untuk approval |
| Mutasi saat pengajuan PENDING | Approver tidak berubah otomatis; HR bisa reassign |
| Override atasan (matrix org, proyek) | `employees.supervisor_override_id` opsional, berlaku dulu bila diisi |

## 4. Contoh struktur

```mermaid
flowchart TD
  DIRUT[BOD: Direktur Utama] --> DP[BOD: Direktur Produksi]
  DIRUT --> DK[BOD: Direktur Keuangan & SDM]
  DP --> GM1[BOD-1: GM Aerostructure]
  GM1 --> M1[BOD-2: Manager Machining]
  M1 --> AM1[BOD-3: Asman Machining CNC]
  AM1 --> KS1[BOD-4: Kasi CNC Shift A]
  KS1 --> S1[Staf: Operator CNC]
  DK --> GMSDM[BOD-1: GM SDM]
  GMSDM --> MHR[BOD-2: Manager HR Ops]
```

Contoh: Operator CNC mengajukan cuti → atasan langsung = Kasi CNC Shift A (BOD-4) → HR.
Jika jabatan Kasi kosong → Asman Machining CNC (BOD-3).

## 5. Penggunaan level di modul lain

| Modul | Pemakaian `bod_level` |
|---|---|
| Approval | Step `SUPERIOR_AT_LEVEL` (misal dinas > 50 jt → BOD-1) |
| Overtime | `overtime_eligible` per level (default: BOD s/d BOD-3 tidak dapat upah lembur — konfigurable) |
| Business Trip | Tarif uang harian & kelas transport per level |
| Payroll | Grade & tarif dasar tunjangan kinerja |
| Announcement | Target audiens per level |
| Dashboard | BOD melihat seluruh perusahaan, BOD-1 divisinya, dst. (scope data, lihat 09-SECURITY) |
