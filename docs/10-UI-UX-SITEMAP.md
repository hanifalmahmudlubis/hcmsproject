# 10 — UI/UX, Sitemap & Wireframe

Visual design system (warna, tipografi, komponen): **16-DESIGN-SYSTEM**.

## 1. Prinsip UX
1. **Mobile-first untuk karyawan** (absen & pengajuan dari HP); **desktop-first untuk HR/payroll** (tabel padat).
2. Aksi utama ≤ 2 tap dari dashboard: Check-in, Ajukan, Approve.
3. Status selalu terlihat: badge warna + teks (jangan hanya warna — aksesibilitas).
4. Setiap list punya: loading skeleton, empty state dengan CTA, error state dengan retry.
5. Aksi destruktif/irreversibel (lock payroll, reject) → dialog konfirmasi dengan ringkasan dampak.
6. Bahasa Indonesia baku, singkat. Angka uang `Rp 7.500.000`, tanggal `21 Des 2026`.

## 2. Sitemap

```mermaid
flowchart TD
  L[Login] --> D[Dashboard]
  D --> P[Profil Saya]
  D --> AB[Absensi]
  AB --> AB1[Check-in / Check-out]
  AB --> AB2[Riwayat & Rekap]
  AB --> AB3[Koreksi Absen]
  D --> PG[Pengajuan]
  PG --> PG1[Cuti]
  PG --> PG2[Izin]
  PG --> PG3[Lembur]
  PG --> PG4[Perjalanan Dinas]
  D --> AP[Persetujuan / Inbox]
  D --> SL[Slip Gaji]
  D --> KN[Kinerja / KPI]
  D --> PL[Pelatihan & Sertifikasi]
  D --> DK[Dokumen Saya]
  D --> PN[Pengumuman]
  D --> TM[Tim Saya - manager]
  D --> HR[Admin SDM]
  HR --> HR1[Karyawan]
  HR --> HR2[Organisasi & Jabatan]
  HR --> HR3[Master Absensi: lokasi, jadwal, libur]
  HR --> HR4[Master Cuti & Saldo]
  HR --> HR5[Rekrutmen]
  HR --> HR6[Pelatihan]
  HR --> HR7[Pengumuman]
  D --> PY[Payroll]
  PY --> PY1[Periode & Run]
  PY --> PY2[Komponen & Tarif]
  PY --> PY3[Adjustment & Pinjaman]
  PY --> PY4[Laporan & Export]
  D --> ST[Pengaturan Sistem]
  ST --> ST1[Perusahaan / White-label]
  ST --> ST2[User & Role]
  ST --> ST3[Alur Approval]
  ST --> ST4[Token API]
  ST --> ST5[Audit Log]
  CR[Halaman Karir publik] --> CR1[Detail Lowongan & Lamar]
```

Menu ditampilkan sesuai permission (bukan sekadar disembunyikan — backend tetap mengecek).

## 3. Dashboard per role
| Role | Widget |
|---|---|
| Employee | Kartu absen hari ini (tombol besar Check-in/out + jam + status lokasi), saldo cuti, pengajuan terakhir & statusnya, pengumuman terbaru, slip gaji terakhir |
| Manager | + Inbox approval (jumlah per jenis), kehadiran tim hari ini (hadir/telat/cuti/alpha), kalender cuti tim |
| HR | Rekap kehadiran perusahaan, approval HR menunggu, kontrak/sertifikat akan kedaluwarsa, karyawan baru |
| Payroll | Status payroll periode berjalan, checklist (cut-off absen ✓, lembur ✓, KPI ✓), anomali (THP negatif, data rekening kosong) |
| BOD | Headcount, turnover, kehadiran %, biaya lembur, biaya payroll per divisi (tren 12 bulan) |

## 4. Wireframe kunci (low-fi)

### 4.1 Check-in (mobile)
```
┌─────────────────────────────┐
│  Senin, 21 Des 2026   07:58 │
│  Jadwal: 07:30 – 16:30      │
│ ┌─────────────────────────┐ │
│ │   [ preview kamera ]    │ │
│ └─────────────────────────┘ │
│  📍 Kantor Pusat — 42 m ✓    │
│     (akurasi GPS 15 m)      │
│ ┌─────────────────────────┐ │
│ │      CHECK-IN           │ │  ← tombol besar, disabled sampai GPS+foto siap
│ └─────────────────────────┘ │
│  Di luar area? isi alasan   │
└─────────────────────────────┘
```
State: minta izin lokasi/kamera → loading GPS → siap → submit → sukses (tampilkan jam tercatat server) / gagal (pesan + coba lagi). Jika izin ditolak: instruksi cara mengaktifkan.

### 4.2 Form pengajuan cuti
```
Jenis cuti   [Cuti Tahunan ▾]     Saldo tersedia: 9 hari
Tanggal      [05/01/2027] s/d [07/01/2027]  → 3 hari kerja (otomatis)
Alasan       [______________________]
Lampiran     [Pilih file] (wajib untuk sakit > 2 hari)
Approver     1. Budi S. (Kasi CNC)  →  2. HR
             [Batal]   [Ajukan]
```
Preview urutan approver **sebelum** submit (transparansi).

### 4.3 Inbox approval (desktop & mobile)
Tabel/list: Pemohon · Jenis · Ringkasan (3 hari, 5–7 Jan) · Diajukan · SLA (badge merah jika lewat) · Aksi [Setujui] [Tolak].
Detail drawer: data pengajuan, lampiran, saldo pemohon, konflik dengan cuti anggota tim lain, riwayat approval, kolom catatan.
Bulk approve (P1) hanya untuk jenis tertentu (izin, lembur).

### 4.4 Payroll run
Stepper: `Draft → Dihitung → Direview → Dikunci → Dipublikasi`.
Tabel karyawan: NIK, Nama, Unit, Bruto, Potongan, PPh21, THP, flag anomali. Klik baris → rincian komponen + snapshot input ("kenapa angkanya segini").
Tombol Lock: dialog "Setelah dikunci, perubahan hanya lewat adjustment periode berikutnya. Total THP Rp X untuk N karyawan."

### 4.5 Slip gaji
List per bulan → tombol Unduh PDF. Tampilan web ringkas: Pendapatan, Potongan, THP.

## 5. Notifikasi
- In-app (ikon lonceng, badge jumlah) + email.
- Template: "Pengajuan cuti Anda (5–7 Jan 2027) **disetujui** oleh HR." / "Ada 3 pengajuan menunggu persetujuan Anda."

## 6. Aksesibilitas
Kontras ≥ 4.5:1, fokus keyboard terlihat, label form eksplisit, error dikaitkan ke field (`aria-describedby`), target sentuh ≥ 44px, tidak bergantung pada warna saja, tabel dengan header yang benar.
