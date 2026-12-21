# 12 — Testing & QA Strategy

## 1. Piramida test
| Level | Tools | Target |
|---|---|---|
| Unit | Pest | Calculators payroll, resolver atasan, hitung hari kerja, geofence, state machine approval — **wajib 100% cabang untuk payroll** |
| Feature (HTTP) | Pest + Laravel HTTP testing, DB Postgres test | Setiap endpoint API: sukses, validasi 422, 403/404 (IDOR), 409 state |
| Browser/E2E | Playwright (atau Laravel Dusk) | 5 alur kritis (§3) |
| Load | k6 | Check-in serentak, payroll run |
| Security | `composer audit`, test RLS, review manual | Setiap rilis |

DB test **memakai PostgreSQL** (container lokal / Supabase branch), bukan SQLite — perilaku constraint, jsonb, lock berbeda.

## 2. Aturan
- Bug fix wajib ada regression test yang gagal sebelum fix.
- Factory untuk semua model; data dummy sintetis (jangan pakai data karyawan asli).
- Waktu dibekukan (`$this->travelTo()`) untuk test absen/cuti/payroll.
- Test payroll memakai angka yang dihitung manual & ditulis di komentar (sumber kebenaran = hitungan manual tervalidasi HR).

## 3. Alur E2E kritis
1. Login → check-in di dalam geofence → check-out → rekap menampilkan HADIR.
2. Employee ajukan cuti 3 hari → atasan approve → HR approve → saldo berkurang 3, absensi CUTI.
3. Atasan reject dengan catatan → saldo kembali, pemohon dapat notifikasi.
4. Lembur disetujui + check-out lebih lambat → payroll menghitung jam lembur yang benar.
5. Payroll calculate → review → lock → publish → karyawan unduh slip; karyawan lain tidak bisa.

## 4. Test case kritis per modul (contoh)
| ID | Skenario | Ekspektasi |
|---|---|---|
| TC-ATT-01 | Check-in 2× hari yang sama | 409 `ALREADY_CHECKED_IN` |
| TC-ATT-02 | Koordinat 500 m dari kantor, mode blok | 422 `OUTSIDE_GEOFENCE` |
| TC-ATT-03 | Waktu device dimanipulasi | Waktu tersimpan = waktu server |
| TC-LV-01 | Cuti melewati libur nasional | Hari libur tidak dihitung |
| TC-LV-02 | Dua pengajuan bersamaan menghabiskan saldo | Salah satu gagal (lock/constraint) |
| TC-APV-01 | Approver bukan current approver memanggil approve | 403 |
| TC-APV-02 | Dua HR approve bersamaan | Satu sukses, satu 409 |
| TC-APV-03 | Jabatan atasan kosong | Naik ke level berikutnya |
| TC-APV-04 | Pemohon = approver (Plt) | Step dilewati ke atas |
| TC-PAY-01..07 | Lihat 05-PAYROLL §7 | |
| TC-SEC-01 | Employee A GET `/payslips/{id-milik-B}` | 404 |
| TC-SEC-02 | Semua tabel public punya RLS enabled | Test query `pg_class.relrowsecurity` |
| TC-SEC-03 | Upload `.php` berganti nama `.jpg` | Ditolak (cek MIME isi) |

## 5. Load test target (validasi, bukan klaim)
- 500 check-in dalam 5 menit (simulasi jam masuk), p95 < 2 detik, error 0%.
- Payroll 5.000 karyawan selesai < 15 menit di worker tunggal.
Hasil dicatat di `docs/perf-results.md` setiap rilis besar.

## 6. UAT
- UAT payroll: jalankan paralel dengan payroll lama minimal 2 periode; selisih per karyawan harus 0 atau dijelaskan.
- Checklist UAT per modul ditandatangani perwakilan HR (jika ada pengguna nyata).
