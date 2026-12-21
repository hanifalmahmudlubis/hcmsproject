# Panduan Atasan (manager / BOD)

Atasan memegang semua fitur karyawan ([karyawan.md](karyawan.md)) ditambah yang di bawah ini.

## Inbox approval
- `/approvals` — daftar pengajuan yang menunggu Anda (cuti, izin, lembur, dinas, koreksi absensi, pelatihan, permintaan rekrutmen).
- Buka `/approvals/{id}` lalu pilih: **Setujui**, **Tolak**, atau **Kembalikan** (minta perbaikan). Isi alasan bila diminta.
- Delegasi saat cuti/dinas: `/approval-delegations`.
- **Eskalasi**: approval yang lewat batas waktu (SLA) dieskalasi ke atasan Anda, jadi jangan menunda.

## Tim
- `/team` — daftar bawahan Anda.
- `/org-chart` — bagan organisasi.
- `/employees/{id}` — profil bawahan (sebatas ruang lingkup Anda). Dokumen bawahan hanya kategori yang diizinkan: `/employees/{id}/documents`.
- Rekap: `/attendance/summary` (absensi, ada ekspor CSV), `/leave-calendar` (kalender cuti tim), `/business-trips/report` (laporan dinas, ada ekspor CSV).

## Penilaian kinerja
- `/performance/team` — daftar review bawahan; buka `/performance/reviews/{id}`.
- Tahap target: tetapkan target dan bobot (total harus 100). Tahap penilaian atasan: isi nilai (*manager-assess*). Setelah itu HR melakukan kalibrasi dan finalisasi.
- Riwayat satu karyawan: `/performance/employees/{id}/reviews`.
- Bila karyawan tidak punya atasan langsung, HR yang menggantikan sebagai penilai.

## Permintaan rekrutmen
`/job-requisitions` → *Buat* (`/job-requisitions/create`). Permintaan masuk approval; lowongan hanya dibuat HR dari permintaan yang sudah disetujui.
