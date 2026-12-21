# Rule: Testing

- Framework: Pest. DB test: PostgreSQL (bukan SQLite).
- Fitur baru: minimal 1 test sukses + 1 test gagal validasi + 1 test authorization (403/404).
- Bug fix: tulis test yang gagal dulu, baru perbaiki.
- Payroll/approval/resolver/geofence/hari kerja: unit test untuk setiap cabang & edge case.
- Waktu dibekukan dengan `travelTo()`; tidak bergantung jam nyata.
- Factory + data sintetis; jangan data asli.
- Jangan menghapus/melemahkan test agar hijau. Jika test lama salah, jelaskan alasannya di laporan.
- Laporkan perintah test yang dijalankan dan hasilnya apa adanya.
