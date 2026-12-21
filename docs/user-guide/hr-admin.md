# Panduan HR (HR Admin, Recruiter, Training) & Finance

HR memegang semua fitur karyawan ([karyawan.md](karyawan.md)). Menu yang tampil bergantung pada peran Anda.

## Karyawan (`hr_admin`)
- Daftar: `/employees`; tambah: `/employees/create`; ubah: `/employees/{id}/edit`; detail: `/employees/{id}`.
- Keluarga: `/employees/{id}/family`. Penempatan/mutasi jabatan dan gaji dasar dicatat dari halaman detail (`/employees/{id}`).
- Nonaktif karyawan = ubah status dan tanggal akhir; penempatan aktif tidak ditutup otomatis.
- **Impor massal**: `/employees/import` (unduh templat di `/employees/import/template`). Diproses langsung, cocok untuk sampai sekitar 5.000 baris.

## Struktur organisasi
- Unit: `/org-units`; jabatan: `/positions`; bagan: `/org-chart`.

## Jadwal, lokasi, libur
- Lokasi kerja (geofence): `/work-locations`
- Jadwal kerja: `/work-schedules`
- Hari libur: `/holidays`
- Tipe cuti: `/leave-types`
- Koreksi absensi karyawan yang diajukan masuk lewat approval; rekap: `/attendance/summary`.

## Dokumen
Per karyawan: `/employees/{id}/documents` (unggah, hapus). Hanya HR yang mengunggah; berkas pdf/jpg/png ≤ 5 MB. Hapus = soft delete (berkas disimpan untuk audit). Pengingat dokumen kedaluwarsa dikirim otomatis H-30 dan H-7.

## Pengumuman
`/announcements/manage` → *Buat* `/announcements/create`; ubah `/announcements/{id}/edit`. Target audiens: semua, atau per unit/level BOD. HR melihat jumlah pembaca. Lampiran dan prioritas pengumuman: **belum tersedia**.

## Periode kinerja
`/performance/periods`: buat periode, **buka** (review otomatis dibuat untuk karyawan aktif), **tutup**. Finalisasi review per karyawan dari `/performance/reviews/{id}`. Karyawan baru di tengah periode ditambahkan manual. Komentar kalibrasi: **belum tersedia**.

## Rekrutmen (`hr_recruiter`)
1. Permintaan (requisition) disetujui lewat approval: `/job-requisitions`.
2. Buat lowongan: `/job-postings` → `/job-postings/create` (hanya dari permintaan yang disetujui). Halaman publik pelamar: `/careers`.
3. Lamaran: `/applications`; detail dan CV di `/applications/{id}`. Geser tahap (Screening, Test, Interview, Medical, Offering) dari halaman detail.
4. **Hire** dari tahap Offering membuat karyawan ACTIVE minimal beserta checklist onboarding; lengkapi jabatan, gaji, dan akun secara manual.
- Data kandidat dianonimkan otomatis setelah 365 hari. Captcha pelamar dan halaman lowongan internal: **belum tersedia**.

## Pelatihan (`hr_training`)
- Katalog: `/trainings/manage`, buat `/trainings/create`. Edit pelatihan lewat web: **belum tersedia**.
- Hasil peserta dan sertifikat dicatat dari halaman pelatihan `/trainings/{id}`. Pengingat sertifikasi H-60/H-30. Matriks kompetensi: **belum tersedia**.

## Alur approval (Super Admin)
Pengaturan alur ada di `/settings/approval-flows` (lihat [super-admin.md](super-admin.md)). HR cukup memantau status pengajuan.

## Finance (`finance`)
Laporan dinas semua karyawan: `/business-trips/report` (ekspor `/business-trips/report/export`).
