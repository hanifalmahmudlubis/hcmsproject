# 04 — Approval Workflow Engine

## 1. Kenapa engine generik?
Cuti, izin, lembur, dinas, koreksi absen, pelatihan, rekrutmen semuanya pola yang sama: **pengajuan → serangkaian approver → final status**. Satu engine mencegah 7 implementasi approval yang berbeda-beda (dan 7 sumber bug).

Batasan sengaja (YAGNI): **hanya sequential steps**. Tidak ada parallel approval / voting / BPMN designer di v1. Jika nanti dibutuhkan, tambah tipe step baru.

## 2. Model

| Tabel | Fungsi |
|---|---|
| `approval_flows` | Flow per `request_type` (LEAVE, PERMISSION, OVERTIME, BUSINESS_TRIP, ATTENDANCE_CORRECTION, TRAINING, MPP) |
| `approval_flow_steps` | Urutan step: `sequence`, `approver_type`, `approver_value`, `condition` (JSON), `sla_hours` |
| `approval_requests` | Instance; polymorphic ke pengajuan (`approvable_type`, `approvable_id`), `status`, `current_step` |
| `approval_actions` | Riwayat aksi immutable: step, approver, aksi, catatan, waktu, `on_behalf_of` (delegasi) |
| `approval_delegations` | Delegasi: dari user, ke user, rentang tanggal, jenis pengajuan (opsional) |

`approver_type`:
| Tipe | `approver_value` | Resolusi |
|---|---|---|
| `DIRECT_SUPERIOR` | — | `atasanLangsung(pemohon)` |
| `SUPERIOR_AT_LEVEL` | `1` (BOD-1) | `atasanPadaLevel(pemohon, 1)` |
| `ROLE` | `hr_admin` | Siapa pun dengan role tsb (scope unit opsional) — first come first served |
| `USER` | user_id | User spesifik |

`condition` contoh: `{"field":"total_amount","op":">","value":50000000}` → step hanya aktif jika kondisi terpenuhi. Operator v1: `> >= < <= == in`; gabungan `{"any":[...]}` (OR) / `{"all":[...]}` (AND), maks 5 tingkat.

**Approver di-resolve saat step aktif** (bukan saat submit) dan disimpan ke `approval_requests.current_approver_id` untuk query inbox yang cepat.

## 3. State machine

```mermaid
stateDiagram-v2
  [*] --> DRAFT
  DRAFT --> PENDING: submit
  PENDING --> PENDING: approve (masih ada step berikutnya)
  PENDING --> APPROVED: approve (step terakhir)
  PENDING --> REJECTED: reject
  PENDING --> RETURNED: return (minta revisi)
  RETURNED --> PENDING: resubmit
  PENDING --> CANCELLED: cancel oleh pemohon
  APPROVED --> CANCEL_PENDING: ajukan pembatalan
  CANCEL_PENDING --> CANCELLED: disetujui
  CANCEL_PENDING --> APPROVED: ditolak
  APPROVED --> [*]
  REJECTED --> [*]
  CANCELLED --> [*]
```

Status pengajuan yang ditampilkan ke user dapat lebih deskriptif (`PENDING_SUPERVISOR`, `PENDING_HR`) — diturunkan dari `status` + nama step aktif.

## 4. Alur cuti (default flow LEAVE)

| Step | Approver | Kondisi |
|---|---|---|
| 1 | `DIRECT_SUPERIOR` | selalu |
| 2 | `SUPERIOR_AT_LEVEL` = 2 | jika `days > 5` (opsional, contoh) |
| 3 | `ROLE` = `hr_admin` | selalu (validasi administrasi) |

```mermaid
sequenceDiagram
  actor E as Employee
  participant W as Web/API
  participant S as LeaveService
  participant A as ApprovalService
  actor M as Atasan
  actor H as HRD
  E->>W: POST /leave-requests
  W->>S: validasi (saldo, overlap, hari kerja)
  S->>S: reserve saldo
  S->>A: start(LEAVE, request)
  A->>A: resolve step 1 → atasan
  A-->>M: notifikasi
  M->>W: POST /approvals/{id}/approve
  W->>A: act(APPROVE)
  A->>A: step 2 → role hr_admin
  A-->>H: notifikasi
  H->>W: POST /approvals/{id}/approve
  W->>A: act(APPROVE) — step terakhir
  A->>S: onApproved(request)
  S->>S: potong saldo final, tandai absensi CUTI
  A-->>E: notifikasi APPROVED
```

Jika reject di step mana pun → `onRejected` → saldo reserve dikembalikan → notifikasi ke pemohon.

## 5. Kontrak integrasi modul

Setiap model yang bisa di-approve mengimplementasikan interface:

```php
interface Approvable
{
    public function requester(): Employee;            // pemohon
    public function approvalContext(): array;         // data utk condition: days, total_amount, type
    public function onApproved(): void;               // efek samping saat final approve
    public function onRejected(): void;
    public function onCancelled(): void;
}
```

`ApprovalService::act()` berjalan dalam **satu DB transaction** dengan `SELECT ... FOR UPDATE` pada `approval_requests` untuk mencegah dua approver (role HR) memproses bersamaan (race condition).

## 6. Aturan keamanan & integritas
1. Hanya `current_approver_id` (atau delegasinya, atau role untuk step ROLE) yang boleh bertindak — dicek di Policy, **bukan hanya di UI**.
2. Pemohon ≠ approver. Jika approver ter-resolve = pemohon → lompat ke step/level berikutnya.
3. Approver yang sama di 2 step berurutan → konfigurable: auto-approve step kedua atau tetap minta aksi.
4. Reject & return **wajib catatan**.
5. `approval_actions` append-only (tidak ada update/delete via aplikasi).
6. Aksi idempotent: mengirim approve 2x pada step yang sama → request kedua ditolak `409 CONFLICT`.

## 7. Delegasi & eskalasi
- **Delegasi:** jika approver punya delegasi aktif pada tanggal aksi → `current_approver_id` = delegatee; aksi dicatat `on_behalf_of`.
- **Eskalasi (scheduler tiap jam):** step PENDING melewati `sla_hours` (hari kerja) → kirim reminder; melewati 2× SLA → pindah ke atasan approver, catat aksi `ESCALATED`. Konfigurable per flow (bisa dimatikan).

## 8. Flow default lain (contoh, konfigurable)

| Jenis | Steps |
|---|---|
| PERMISSION | Atasan langsung |
| OVERTIME | Atasan langsung; + BOD-2 jika hari libur atau > 3 jam |
| ATTENDANCE_CORRECTION | Atasan langsung → HR |
| BUSINESS_TRIP | Atasan langsung → BOD-2 jika > 10 jt → BOD-1 jika > 50 jt → BOD jika luar negeri → Keuangan (role) |
| TRAINING | Atasan langsung → HR (Training) |
| MPP (permintaan tenaga kerja) | BOD-1 unit → HR → BOD (Direktur SDM) |

### 7.1 Eskalasi SLA (FR-APV-06) — Tahap 13B
- Command `approvals:escalate` (dijadwalkan tiap jam) memproses step aktif pada flow `escalation_enabled`. SLA = `sla_hours` step, atau `hcms.approval.default_sla_hours` (16 = 2 hari kerja × 8 jam, TODO(verify)).
- Jam berlalu = jam kalender sejak step aktif dikurangi jam pada hari non-kerja (Sabtu/Minggu/libur via `WorkdayCalendar`).
- ≥ 1× SLA: notifikasi `reminder` ke approver (sekali per step). ≥ 2× SLA: approver dipindah ke atasan langsung approver saat ini, `approval_actions` ESCALATED (actor null, `on_behalf_of` = approver lama) + notifikasi `escalated` (sekali per step).
- Tidak dieskalasi bila tidak ada atasan/atasan tanpa akun/atasan = pemohon (dibiarkan + log). Step ROLE hanya mendapat reminder (tidak ada atasan untuk role).
