# Panduan Pengguna HCMS

Panduan singkat per peran. Semua alamat menu ditulis sebagai path (mis. `/leave-requests`) yang dibuka dari alamat situs HCMS perusahaan Anda. Menu yang tampil di sidebar mengikuti peran Anda; bila sebuah menu tidak muncul, peran Anda tidak memiliki hak aksesnya.

| Panduan | Untuk |
|---|---|
| [karyawan.md](karyawan.md) | Semua karyawan |
| [atasan.md](atasan.md) | Atasan / manajer / BOD |
| [hr-admin.md](hr-admin.md) | HR Admin, HR Recruiter, HR Training, Finance |
| [payroll.md](payroll.md) | Payroll Officer & Payroll Approver |
| [super-admin.md](super-admin.md) | Super Admin |

## Login, profil, keluar
- Login di `/login` dengan email dan kata sandi. Percobaan login dibatasi; bila terlalu sering salah, tunggu sebentar.
- 2FA wajib untuk HR, payroll, dan super admin (ikuti petunjuk di layar saat login pertama).
- Profil Anda: `/profile`. Keluar: tombol *Keluar* di pojok kanan atas.
- Halaman awal setelah login: `/dashboard`.
- Lupa kata sandi / reset sendiri: **belum tersedia** di antarmuka; minta Super Admin.

## Notifikasi
Ikon lonceng di header membuka `/notifications`. Dari sana Anda bisa menandai satu atau semua notifikasi sudah dibaca. Notifikasi saat ini **hanya di dalam aplikasi**; notifikasi email **belum tersedia**.

## Peran dan yang bisa dilakukan
Satu orang bisa memegang beberapa peran. Role dasar `employee` dimiliki semua karyawan.

| Peran | Kemampuan utama |
|---|---|
| `employee` | Absensi, cuti, izin, lembur, dinas, slip gaji, dokumen sendiri, pengumuman, kinerja, pelatihan |
| `manager` / `bod` | Semua milik karyawan + lihat tim, struktur organisasi, rekap absensi/cuti/lembur/dinas tim, penilaian kinerja bawahan, ajukan permintaan rekrutmen, approval |
| `hr_admin` | Kelola karyawan & impor, struktur organisasi, jadwal/lokasi/libur, tipe cuti, koreksi absensi, dokumen, pengumuman, periode kinerja |
| `hr_recruiter` | Lowongan, lamaran, perekrutan |
| `hr_training` | Katalog pelatihan, hasil & sertifikat |
| `payroll_officer` | Periode & run gaji, komponen, setting, adjustment, pinjaman, ekspor |
| `payroll_approver` | Mengunci dan mempublikasikan run gaji, ekspor |
| `finance` | Laporan & pengelolaan dinas |
| `super_admin` | Pengguna & role, token integrasi, audit log, identitas perusahaan, alur approval. **Tidak otomatis melihat gaji.** |

Approval (cuti, izin, lembur, dinas, koreksi absensi, pelatihan, permintaan rekrutmen) berjalan lewat satu mesin: pemohon mengajukan, lalu setiap tingkat menyetujui, menolak, atau mengembalikan. Approval yang lewat SLA dieskalasi ke atasan.
