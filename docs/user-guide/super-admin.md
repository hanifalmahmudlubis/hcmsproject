# Panduan Super Admin

Peran ini mengelola sistem, bukan gaji (tidak otomatis melihat data payroll).

## Pengguna & role
- Daftar: `/settings/users`; detail dan role: `/settings/users/{id}`.
- Ubah role pengguna (satu orang bisa banyak role). Hati-hati memisahkan Payroll Officer dan Payroll Approver.
- Aktifkan/nonaktifkan akun dari halaman detail pengguna.
- **Reset 2FA** pengguna yang kehilangan perangkat: dilakukan dari halaman detail pengguna bila fiturnya sudah dirilis bersama 2FA wajib (HR/payroll/super admin). Reset kata sandi dari antarmuka: **belum tersedia**.

## Token integrasi
`/settings/api-tokens`: buat token (pilih ability minimal: `employees.read`, `attendance.read`, `leave.read`, `payroll.read`), simpan nilainya saat ditampilkan karena tidak muncul lagi, dan cabut kapan saja. Catatan: penegakan ability per endpoint masih dikerjakan; sebelum itu token integrasi dapat menerima 403 di endpoint modul.

## Audit log
`/settings/audit-logs` — jejak perubahan data (siapa, kapan, apa). Nominal gaji dimasking.

## Identitas perusahaan
`/settings/company`: nama, nama singkat, alamat, NPWP, logo, warna utama (hex tanpa `#`, harus kontras dengan teks putih). Nilai ini menimpa default konfigurasi.

## Alur approval
`/settings/approval-flows` → pilih tipe (cuti, izin, lembur, dinas, koreksi absensi, pelatihan, MPP) di `/settings/approval-flows/{type}`. Atur tingkat, kondisi (mis. ambang nominal), dan approver. Perubahan berlaku untuk pengajuan baru.
