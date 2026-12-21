# 01 — Product Requirements Document (PRD)

| Item | Nilai |
|---|---|
| Produk | HCMS (Human Capital Management System) white-label |
| Versi dokumen | 0.1 draft |
| Pemilik | Hanif Almahmud Lubis |
| Tanggal | 2026-12-21 |
| Status | Draft — belum divalidasi dengan user HR nyata |

---

## 1. Latar belakang & masalah

Perusahaan menengah–besar (BUMN/manufaktur) dengan ribuan karyawan dan hierarki berlapis (BOD s/d BOD-4) umumnya menghadapi:

1. **Absensi manual / terpisah** → rekap telat, data lembur tidak akurat, payroll butuh rekonsiliasi manual.
2. **Approval berbasis kertas / chat** → tidak ada jejak audit, pengajuan "nyangkut" saat atasan cuti.
3. **Payroll di spreadsheet** → rawan salah rumus, tunjangan (kinerja, pendidikan, anak) dihitung manual, slip gaji dikirim manual.
4. **Data karyawan tersebar** → dokumen kontrak/SK/sertifikat tidak terpusat, sulit dicari saat audit.
5. **Integrasi sulit** → sistem lama tidak punya API, sehingga sulit disambungkan ke ERP, mesin absensi, atau sistem bank.

## 2. Tujuan produk

| # | Tujuan | Ukuran keberhasilan (target) |
|---|---|---|
| G1 | Satu sumber kebenaran data karyawan & organisasi | 100% karyawan aktif punya profil lengkap (NIK, jabatan, unit, atasan) |
| G2 | Approval digital dengan jejak audit | ≥ 95% pengajuan selesai tanpa kertas; setiap aksi tercatat (siapa, kapan, apa) |
| G3 | Payroll otomatis & dapat ditelusuri | Payroll run 1.000 karyawan < 5 menit; selisih manual vs sistem = 0 pada UAT |
| G4 | Absensi akurat terhubung ke payroll & lembur | Rekap kehadiran bulanan otomatis, tanpa input ulang |
| G5 | API-first untuk integrasi | Semua fitur inti dapat diakses via REST API terdokumentasi |
| G6 | White-label | Ganti perusahaan cukup lewat konfigurasi + seed, tanpa ubah kode |

> Angka target di atas adalah **target desain**, bukan hasil benchmark. Validasi lewat load test (lihat 12-TESTING-QA).

## 3. Non-goals (di luar scope v1)

- Aplikasi mobile native (Android/iOS) — v1 **web responsive saja**.
- Integrasi langsung ke bank (transfer gaji otomatis) — v1 cukup **export file** (CSV/format bank).
- e-Filing pajak (e-Bupot) otomatis — v1 cukup laporan PPh 21 untuk diunggah manual.
- Multi-tenant dalam satu database (SaaS banyak perusahaan sekaligus) — v1 **single-tenant per deployment** (lihat ADR-0004).
- Face recognition di MVP — dipindah ke fase 2 (lihat ADR-0005).

## 4. Persona & role

| Persona | Level contoh | Kebutuhan utama |
|---|---|---|
| **Karyawan (Employee)** | BOD-4 / pelaksana | Absen, ajukan cuti/izin/lembur/dinas, lihat slip gaji, lihat pengumuman |
| **Atasan (Manager)** | BOD-1 s/d BOD-3 | Approve/reject bawahan, lihat kehadiran tim, nilai KPI tim |
| **Direksi (BOD)** | BOD | Approval level tertinggi (dinas besar, rekrutmen), dashboard eksekutif |
| **HR Admin** | Unit SDM | Kelola data karyawan, validasi cuti, master data, rekrutmen, pelatihan |
| **Payroll Officer** | Unit SDM/Keuangan | Setup komponen gaji, jalankan payroll, publish slip |
| **Super Admin / IT** | — | Konfigurasi perusahaan, user, role, integrasi API |
| **Kandidat (eksternal)** | — | Melamar lowongan (halaman karir publik) |
| **Sistem eksternal** | — | Konsumsi API (ERP, mesin absen, BI) |

Satu user bisa punya beberapa role (misal Manager + HR Admin).

## 5. Ruang lingkup fitur (modul)

Prioritas: **P0** = MVP wajib, **P1** = rilis 1.1, **P2** = fase 2.

| # | Modul | Fitur | Prioritas |
|---|---|---|---|
| M1 | Employee Management | Data karyawan, profil, NIK, jabatan, divisi, keluarga (untuk tunjangan anak), rekening, NPWP, status PTKP | P0 |
| M2 | Organization Management | Struktur organisasi (tree), unit/departemen, jabatan, level BOD s/d BOD-4, atasan langsung | P0 |
| M3 | Attendance | Check-in/out, GPS geofence, foto selfie, rekap harian/bulanan, koreksi absen | P0 (face recognition P2) |
| M4 | Leave Management | Cuti tahunan, sakit, izin, cuti khusus; saldo cuti; approval atasan → HR | P0 |
| M5 | Permission Management | Izin keluar kantor (jam), keperluan pribadi, keperluan dinas singkat | P0 |
| M6 | Overtime | Pengajuan lembur, approval, hitung jam lembur (dari absen aktual), masuk payroll | P0 |
| M7 | Business Trip | Pengajuan perjalanan dinas, tujuan, anggaran, approval berjenjang by nominal, realisasi | P1 |
| M8 | Payroll | Komponen gaji, tunjangan (kinerja, pendidikan 1x/tahun, anak), potongan, BPJS, PPh 21, payroll run, slip PDF | P0 |
| M9 | Approval Engine | Engine generik dipakai M4–M7, M10, M11; delegasi; eskalasi | P0 |
| M10 | Performance Management | KPI, periode penilaian, self-assessment, penilaian atasan, skor → tunjangan kinerja | P1 |
| M11 | Recruitment | Permintaan tenaga kerja (MPP), lowongan, lamaran, tahapan seleksi, onboarding checklist | P2 |
| M12 | Training & Development | Katalog pelatihan, pendaftaran, sertifikasi + masa berlaku, riwayat kompetensi | P2 |
| M13 | Document Management | Upload kontrak, SK, sertifikat; kategori; masa berlaku; akses berbasis role | P1 |
| M14 | Announcement | Pengumuman (target: semua/unit/level), pin, lampiran, status dibaca | P1 |
| M15 | Public REST API | Token API, rate limit, dokumentasi OpenAPI | P0 (inti), P1 (lengkap) |
| M16 | Audit & Reporting | Audit log, laporan kehadiran, laporan payroll, export Excel/CSV | P0 (audit), P1 (laporan) |

## 6. User stories utama (ringkas)

Detail + acceptance criteria di **02-FUNCTIONAL-REQUIREMENTS**.

- Sebagai **karyawan**, saya ingin check-in dari HP di area kantor agar kehadiran tercatat tanpa mesin fingerprint.
- Sebagai **karyawan**, saya ingin mengajukan cuti dan melihat statusnya agar tidak perlu menanyakan atasan.
- Sebagai **atasan**, saya ingin melihat daftar pengajuan bawahan yang menunggu saya dan menyetujui/menolak dengan catatan.
- Sebagai **HR**, saya ingin memvalidasi cuti yang sudah disetujui atasan agar saldo cuti dan administrasi tercatat benar.
- Sebagai **payroll officer**, saya ingin menjalankan payroll bulanan yang otomatis menarik data absen, lembur, dan tunjangan, lalu menguncinya sebelum publish slip.
- Sebagai **karyawan**, saya ingin mengunduh slip gaji PDF saya sendiri (dan tidak bisa melihat slip orang lain).
- Sebagai **direksi**, saya ingin menyetujui perjalanan dinas dengan anggaran di atas batas tertentu.
- Sebagai **sistem ERP**, saya ingin menarik data karyawan & hasil payroll via API.

## 7. Alur utama: pengajuan cuti (sesuai permintaan)

```mermaid
flowchart LR
  A[Employee<br/>ajukan cuti] --> B{Saldo cukup &<br/>tanggal valid?}
  B -- tidak --> A
  B -- ya --> C[Status: PENDING_SUPERVISOR]
  C --> D{Atasan langsung}
  D -- reject --> R[REJECTED]
  D -- approve --> E[Status: PENDING_HR]
  E --> F{HRD validasi}
  F -- reject --> R
  F -- approve --> G[APPROVED<br/>saldo dipotong,<br/>kalender & absen ditandai]
```

Detail state machine, delegasi, dan eskalasi: **04-APPROVAL-WORKFLOW**.

## 8. Kebutuhan non-fungsional

| Kategori | Requirement |
|---|---|
| Performa | Halaman umum p95 < 1 detik pada 200 user bersamaan; check-in < 2 detik (di luar upload foto) |
| Skala desain | Hingga ±5.000 karyawan per deployment, ±20.000 absensi/hari |
| Ketersediaan | 99,5% jam kerja (target, bergantung SLA Supabase & hosting) |
| Keamanan | HTTPS, password hashing (bcrypt/argon2), RBAC + scope data, audit log, rate limit, OWASP Top 10 |
| Privasi | Kepatuhan UU 27/2022 tentang Pelindungan Data Pribadi (data gaji, kesehatan, biometrik = sensitif) |
| Auditability | Semua perubahan data gaji, approval, dan master data tercatat (before/after) |
| Kebenaran payroll | Perhitungan deterministik & reproducible; payroll yang sudah LOCKED tidak bisa diubah, hanya dikoreksi di periode berikutnya |
| Timezone | Simpan UTC, tampilkan Asia/Jakarta (WIB) — konfigurable per lokasi kerja (WITA/WIT) |
| Bahasa | UI Bahasa Indonesia (siap i18n) |
| Browser | Chrome/Edge/Firefox/Safari 2 versi terakhir; mobile Chrome & Safari |
| Aksesibilitas | Target WCAG 2.2 AA untuk halaman inti |

## 9. Asumsi (WAJIB divalidasi)

| # | Asumsi | Dampak bila salah |
|---|---|---|
| A1 | Hierarki: BOD (Direksi) → BOD-1 → BOD-2 → BOD-3 → BOD-4, plus karyawan non-struktural di bawah BOD-4 | Desain approval berubah |
| A2 | Approval default = atasan langsung (1 level di atas) lalu HR | Konfigurasi flow berbeda |
| A3 | Tunjangan pendidikan dibayar **1x per tahun** pada bulan tertentu (konfigurable), per anak usia sekolah | Rumus payroll berubah |
| A4 | Tunjangan anak bulanan, per anak, maksimum N anak (default 3, konfigurable) | Rumus payroll berubah |
| A5 | Tunjangan kinerja = tarif dasar per grade × faktor skor KPI periode sebelumnya | Butuh modul KPI sebelum tunjangan kinerja otomatis |
| A6 | Lembur dihitung mengikuti PP 35/2021 (upah per jam = 1/173 × upah sebulan) | Nominal lembur salah |
| A7 | Satu deployment = satu perusahaan | Bila ingin SaaS multi-tenant, skema berubah |
| A8 | Karyawan absen via browser HP (GPS tersedia & diizinkan) | Perlu mesin absen / integrasi |

## 10. Risiko utama

| Risiko | Mitigasi |
|---|---|
| Rumus payroll/pajak salah → kerugian finansial & legal | Rumus konfigurable, unit test per komponen, UAT paralel 2 bulan dengan payroll lama |
| GPS dapat dipalsukan (fake GPS) | Geofence + foto selfie + catat akurasi & IP; face recognition di fase 2; anomali dilaporkan ke HR |
| Face recognition = data biometrik sensitif (UU PDP) | Consent eksplisit, enkripsi, retensi terbatas, opsional |
| Scope terlalu besar untuk 1 developer | MVP dibatasi P0; modul P1/P2 bertahap (lihat 11-ROADMAP) |
| Supabase Data API mengekspos tabel jika salah konfigurasi | Laravel konek langsung ke Postgres; aktifkan RLS deny-all / nonaktifkan exposure schema (lihat 09-SECURITY) |
| Atasan cuti → approval macet | Delegasi + eskalasi SLA otomatis |

## 11. Metrik sukses produk (setelah go-live)
- % pengajuan selesai < 2 hari kerja
- Waktu proses payroll bulanan (dari mulai sampai slip terbit)
- Jumlah koreksi payroll per periode (target menurun)
- % absensi dengan anomali (di luar geofence / tanpa foto)
- Adopsi: % karyawan aktif login minimal 1x/minggu

## 12. Rilis
Lihat **11-ROADMAP-SPRINT**: Fase 1 (MVP P0) → Fase 2 (P1) → Fase 3 (P2).
