# Panduan Karyawan

## Absensi
- **Check-in / check-out**: `/attendance/check-in`. Izinkan lokasi (GPS) di browser dan ambil foto selfie bila diminta. Akurasi GPS di atas 50 m ditandai akurasi rendah. Di luar area kerja, check-in ditolak atau diizinkan dengan alasan wajib (sesuai kebijakan perusahaan).
- **Riwayat**: `/attendance`.
- **Koreksi absensi** (lupa absen/salah jam): `/attendance-corrections` → *Buat* (`/attendance-corrections/create`). Pengajuan masuk approval. Satu tanggal tidak boleh punya dua koreksi tertunda; batalkan dulu yang lama.

## Cuti
- Ajukan: `/leave-requests/create`; daftar & status: `/leave-requests`; detail/batal: `/leave-requests/{id}`.
- Saldo: `/leave-balances`. Hak cuti tahunan muncul setelah masa kerja 12 bulan (default perusahaan). Cuti lintas tahun harus diajukan terpisah per tahun. Tidak boleh bentrok dengan dinas aktif.

## Izin
`/permission-requests` (buat di `/permission-requests/create`). Izin yang disetujui mengubah status telat/pulang cepat hari itu menjadi hadir.

## Lembur
`/overtime-requests` (buat di `/overtime-requests/create`). Batas 4 jam/hari dan 18 jam/minggu; pengajuan di atas batas ditolak. Jabatan yang tidak berhak lembur tidak bisa mengajukan. Jam lembur dibayar dari irisan rencana yang disetujui dengan jam absen nyata.

## Perjalanan dinas
- `/business-trips` → *Buat* (`/business-trips/create`), simpan sebagai draf, lalu *Ajukan*. Peserta lain maksimal 20 orang total; tanggal tidak boleh bentrok dengan cuti/dinas peserta.
- Setelah dinas selesai dan disetujui: isi **realisasi biaya** di `/business-trips/{id}/realization` (semua kategori wajib diisi, bukti pdf/jpg/png ≤ 5 MB opsional). Sekali disimpan, dinas berstatus selesai dan tidak bisa diubah.
- Pelunasan/pengembalian selisih ke payroll: **belum tersedia**.

## Slip gaji
`/payslips` (daftar) dan `/payslips/{id}` (rincian, ada tombol unduh). Hanya slip dari run yang sudah dipublikasikan yang muncul. Tautan unduh berlaku 5 menit.

## Dokumen
`/documents` — dokumen pribadi Anda (kontrak, sertifikat, dll.). Upload hanya oleh HR. Karyawan mengajukan perubahan data sendiri: **belum tersedia** (hubungi HR).

## Pengumuman
`/announcements`; buka satu pengumuman untuk menandainya terbaca.

## Kinerja (self-assessment)
`/performance/reviews` → pilih periode → `/performance/reviews/{id}`. Alur: penetapan target, penilaian diri, penilaian atasan, kalibrasi, final. Isi realisasi dan penilaian diri saat tahap Anda. Skor atasan dan skor final disembunyikan sampai status FINAL.

## Pelatihan
- Katalog & daftar: `/trainings` → buka pelatihan → *Daftar* (batal dengan tombol batal). Pendaftaran masuk approval; bila kuota penuh, pendaftaran ditolak.
- Status pendaftaran saya: `/training-enrollments`. Sertifikat saya: `/certifications` (Anda bisa mengunggah sertifikat sendiri).

## Jika Anda juga atasan / didelegasikan
- **Inbox approval**: `/approvals`. Detail dan aksi (setujui, tolak, kembalikan) di `/approvals/{id}`.
- **Delegasi**: `/approval-delegations` untuk menyerahkan wewenang approval sementara ke orang lain. Delegasi tidak berlaku untuk tahap yang ditentukan berdasarkan role.
- Pengajuan yang *dikembalikan* dapat diperbaiki dan diajukan ulang (*resubmit*); pengajuan aktif dapat dibatalkan dari halaman detail.
