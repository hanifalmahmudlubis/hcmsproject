# Rule: Attendance

- Waktu absen = `now()` server (UTC). Abaikan waktu dari device.
- Geofence: haversine di `Support/Geo`; simpan jarak & akurasi. Akurasi buruk (> threshold) → tandai, jangan diam-diam diterima.
- `attendances` UNIQUE(employee_id, date); check-in ganda → 409 `ALREADY_CHECKED_IN`.
- "date" absen ditentukan berdasarkan timezone lokasi kerja karyawan (bukan UTC) — hati-hati shift malam lintas hari.
- Foto ke bucket private; retensi sesuai setting; jangan expose URL publik.
- Hitung hari kerja HANYA lewat `WorkdayCalendar` (jadwal + libur). Jangan duplikasi logika.
- Status harian dihitung ulang dari sumber (absen, cuti, izin, dinas) — idempotent.
