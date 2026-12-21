# 17 — Tahapan Implementasi (Implementation Stages)

Dokumen ini adalah **urutan kerja** project. `11-ROADMAP-SPRINT.md` tetap menjadi estimasi waktu; kalau dua dokumen berbeda urutan, **dokumen ini yang dipakai**.

## 1. Prinsip
1. **Satu tahap pada satu waktu.** Jangan mengerjakan tahap berikutnya sebelum *exit criteria* tahap berjalan terpenuhi.
2. **Kerangka dulu, isi kemudian.** Tahap 1 membuat *semua* fitur ada sebagai kerangka (menu, halaman, route, tabel, model) walaupun belum berfungsi. Tahap 2 dan seterusnya mengisi satu modul sampai benar-benar jalan.
3. **Fondasi sebelum yang bergantung padanya.** Organisasi → Approval → Absensi → Cuti → Lembur → Payroll. Payroll butuh data dari semua modul sebelumnya.
4. **Selesai = lulus exit criteria**, bukan "kodenya sudah ditulis". Tiap tahap harus punya test hijau dan bisa didemokan.
5. **Satu tahap = satu branch atau beberapa PR kecil.** Jangan satu PR raksasa.
6. Status fitur dicatat di §4 dan diperbarui di PR yang menyelesaikan fitur itu.

## 2. Ringkasan tahap

| Tahap | Nama | Hasil yang bisa didemokan | Estimasi kasar* |
|---|---|---|---|
| 0 | Fondasi proyek | Login jalan, terhubung Supabase, CI hijau | 1 minggu |
| 1 | **Kerangka semua fitur** | Seluruh menu & halaman ada, belum berfungsi | 1–2 minggu |
| 2 | Organisasi & Karyawan | CRUD karyawan, struktur BOD, atasan otomatis | 2 minggu |
| 3 | Approval Engine | Pengajuan contoh bisa disetujui/ditolak bertingkat | 2 minggu |
| 4 | Absensi | Check-in/out GPS + foto, rekap harian | 2 minggu |
| 5 | Cuti & Izin | Alur Employee → Atasan → HRD → APPROVED/REJECTED | 2 minggu |
| 6 | Lembur | Pengajuan, approval, jam lembur aktual | 1 minggu |
| 7 | Payroll inti | Hitung gaji, tunjangan, BPJS, PPh 21 | 3 minggu |
| 8 | Payroll output & API | Slip PDF, export, API v1 lengkap, **MVP selesai** | 2 minggu |
| 9 | Perjalanan Dinas | Pengajuan + anggaran + approval bertingkat | 2 minggu |
| 10 | Kinerja (KPI) | Penilaian → faktor tunjangan kinerja | 2 minggu |
| 11 | Dokumen & Pengumuman | Upload dokumen, pengumuman bertarget | 2 minggu |
| 12 | Rekrutmen & Pelatihan | Lowongan, lamaran, pelatihan, sertifikasi | 3 minggu |
| 13 | Hardening & rilis | Audit keamanan, load test, UAT, 2FA | 2 minggu |

\* Estimasi satu developer dibantu AI; revisi setelah Tahap 2 selesai berdasarkan kecepatan nyata.

**MVP = Tahap 0–8.** Tahap 9–13 bisa diurutkan ulang sesuai kebutuhan.

```mermaid
flowchart LR
  T0[0 Fondasi] --> T1[1 Kerangka semua fitur]
  T1 --> T2[2 Org & Karyawan]
  T2 --> T3[3 Approval]
  T3 --> T4[4 Absensi]
  T3 --> T5[5 Cuti & Izin]
  T4 --> T5
  T5 --> T6[6 Lembur]
  T4 --> T6
  T6 --> T7[7 Payroll inti]
  T5 --> T7
  T7 --> T8[8 Payroll output & API]
  T8 --> T9[9 Dinas]
  T8 --> T10[10 KPI]
  T8 --> T11[11 Dokumen & Pengumuman]
  T9 --> T13[13 Hardening]
  T10 --> T13
  T11 --> T12[12 Rekrutmen & Pelatihan]
  T12 --> T13
```

---

## 3. Detail tiap tahap

### Tahap 0 — Fondasi proyek
**Tujuan:** proyek Laravel berjalan di atas Supabase dengan pengaman dasar.

Checklist:
- [ ] Laravel 12 + PHP 8.3, Pest, Pint, Larastan
- [ ] Koneksi Postgres Supabase (`sslmode=require`), disk Storage S3 `supabase`
- [ ] Livewire 3, Tailwind, Vite; layout dasar (sidebar desktop, bottom-nav mobile)
- [ ] Login/logout (web) + Sanctum (API) + rate limit login
- [ ] `spatie/laravel-permission`, `spatie/laravel-activitylog`
- [ ] Helper RLS + test "semua tabel `public` RLS-enabled"
- [ ] `config/hcms.php` + `company_settings` (nama PT, logo, warna)
- [ ] GitHub Actions: pint, larastan, pest, `composer audit`
- [ ] `.env.example` tanpa rahasia

**Exit criteria:** user seed bisa login; `pest` hijau di CI; test RLS lulus.
**Rekomendasi AI:** Sonnet, effort medium.

---

### Tahap 1 — Kerangka semua fitur (skeleton)
**Tujuan:** setiap fitur di PRD *terlihat dan ada tempatnya*, walaupun belum berfungsi. Ini membuat peta proyek utuh, memudahkan demo ke calon pembeli, dan menghindari keputusan struktur yang berubah-ubah nanti.

Yang dibuat untuk **setiap modul** (M1–M16):

| Artefak | Isi pada Tahap 1 |
|---|---|
| Migration | Semua tabel dari `07-DATABASE-DESIGN.md` + RLS enabled + index FK + constraint unik penting |
| Model + Enum | Model dengan `$fillable`, casts, relasi; enum status |
| Factory | Factory dasar untuk semua model |
| Seeder | Roles & permissions, jenis cuti, komponen payroll, flow approval default, perusahaan demo (nama dummy) |
| Route web | Satu route per halaman di sitemap (`10-UI-UX-SITEMAP.md`) |
| Route API | Semua endpoint di `08-API-SPEC.md` terdaftar |
| Controller | Controller tipis; method API mengembalikan `501` dengan error code `NOT_IMPLEMENTED` |
| Halaman | Halaman Blade/Livewire dengan judul, breadcrumb, dan komponen `x-ui.empty-state` + badge **"Dalam pengembangan"** |
| Menu | Sidebar & bottom-nav sesuai role/permission |
| Policy | Kerangka Policy per model (default deny) |
| Registry fitur | `config/hcms.php` → `features` berisi status tiap fitur (lihat di bawah) |
| Test | 1 smoke test per halaman (HTTP 200 untuk yang berhak, 403/404 untuk yang tidak) + 1 test per endpoint stub (501) |

**Registry status fitur** (`config/hcms.php`):
```php
'features' => [
    'employee'    => ['status' => 'skeleton', 'stage' => 2],
    'attendance'  => ['status' => 'skeleton', 'stage' => 4],
    // status: skeleton | in_progress | done
],
```
Halaman stub membaca status ini untuk menampilkan badge. Saat sebuah modul selesai, ubah ke `done` dan stub diganti implementasi nyata.

**Daftar kerangka yang harus ada:**

| Modul | Halaman web (stub) | Endpoint API (stub 501) |
|---|---|---|
| Employee | daftar, detail, form, import, keluarga | `/employees*` |
| Organization | tree unit, jabatan, org chart | `/org-units`, `/positions` |
| Attendance | check-in, riwayat, koreksi, master lokasi/jadwal/libur, rekap | `/attendance*`, `/holidays` |
| Leave | form, daftar, saldo, kalender tim, master jenis cuti | `/leave-*` |
| Permission | form, daftar | `/permission-requests*` |
| Overtime | form, daftar | `/overtime-requests*` |
| Business Trip | form, daftar, realisasi | `/business-trips*` |
| Approval | inbox, detail, delegasi, pengaturan flow | `/approvals*`, `/approval-*` |
| Payroll | periode & run, komponen & tarif, adjustment, slip saya, laporan | `/payroll/*`, `/payslips*` |
| Performance | periode, penilaian saya, penilaian tim | `/performance/*` |
| Recruitment | requisition, lowongan, lamaran, halaman karir publik | `/job-*`, `/applications*`, `/public/jobs*` |
| Training | katalog, pendaftaran, sertifikasi | `/trainings*`, `/certifications` |
| Document | dokumen saya, dokumen karyawan | `/employees/{id}/documents`, `/documents/*` |
| Announcement | daftar, form | `/announcements*` |
| Sistem | perusahaan, user & role, token API, audit log | `/integration-tokens`, `/audit-logs` |

**Yang sengaja BELUM dikerjakan di Tahap 1:** logika bisnis, kalkulasi, validasi detail, upload nyata, notifikasi, PDF, scheduler.

**Exit criteria:**
- Semua halaman di sitemap bisa dibuka (sesuai role) dan menampilkan stub.
- Semua endpoint di API spec terdaftar (`php artisan route:list` cocok) dan stub-nya mengembalikan 501.
- `migrate --seed` jalan bersih di database kosong; semua tabel RLS enabled.
- `pest` hijau; tidak ada fitur yang menampilkan data palsu seolah-olah nyata.

**Rekomendasi AI:** Sonnet, effort medium (banyak file, pola berulang). Pecah jadi beberapa PR per kelompok modul.

---

### Tahap 2 — Organisasi & Karyawan (`docs/03`, FR-EMP, FR-ORG)
- [ ] CRUD org_units (tree), positions (bod_level), assignments (DEFINITIF/PLT/PJS)
- [ ] CRUD employees + keluarga + riwayat jabatan + riwayat gaji
- [ ] Enkripsi NIK KTP/NPWP/rekening
- [ ] `SupervisorResolver`: `atasanLangsung`, `atasanPadaLevel` + semua edge case di dokumen 03
- [ ] Scope data `visibleTo($user)` (employee/manager/BOD/HR)
- [ ] Import CSV dengan laporan error per baris
- [ ] Org chart

**Exit criteria:** test resolver lulus untuk jabatan kosong, Plt, rangkap, puncak hierarki; test IDOR employee lulus; 50 karyawan seed membentuk hierarki BOD–BOD-4 yang benar.
**Rekomendasi AI:** Opus high untuk resolver; Sonnet medium untuk CRUD.

### Tahap 3 — Approval Engine (`docs/04`)
- [ ] Tabel & model flow/step/request/action/delegation
- [ ] `ApprovalService::start/act`, interface `Approvable`
- [ ] Resolver step: DIRECT_SUPERIOR, SUPERIOR_AT_LEVEL, ROLE, USER + kondisi JSON
- [ ] Approve/reject/return/cancel, lock transaksi, 409 pada aksi ganda
- [ ] Delegasi; inbox approver; notifikasi in-app
- [ ] Pengaturan flow (admin)
- [ ] Modul contoh (dummy `Approvable`) untuk menguji engine sebelum modul nyata ada

**Exit criteria:** test TC-APV-01..04 lulus; dua approver bersamaan → satu 409; riwayat append-only.
**Rekomendasi AI:** Opus high (concurrency & state machine).

### Tahap 4 — Absensi (`FR-ATT`)
- [ ] Master lokasi, jadwal kerja, kalender libur
- [ ] Check-in/out (waktu server, GPS, geofence haversine, foto ke Supabase Storage private)
- [ ] Status harian (HADIR/TELAT/PULANG_CEPAT/…), `WorkdayCalendar`
- [ ] Scheduler penandaan ALPHA
- [ ] Koreksi absen (pakai Approval Engine)
- [ ] Rekap harian/bulanan + export Excel

**Exit criteria:** TC-ATT-01..03 lulus; check-in 2× → 409; shift lintas tanggal ditangani; foto tidak dapat diakses publik.
**Rekomendasi AI:** Sonnet high.

### Tahap 5 — Cuti & Izin (`FR-LV`, `FR-PRM`)
- [x] Jenis cuti, saldo (entitled/used/reserved), akrual & carry-over
- [x] Hitung hari kerja (exclude libur)
- [x] Pengajuan cuti → flow Atasan → HRD → APPROVED/REJECTED; reserve/potong/kembalikan saldo
- [x] Pembatalan; kalender cuti tim
- [x] Izin keluar kantor/pribadi/dinas
- [x] Status absensi otomatis CUTI/IZIN/SAKIT

**Exit criteria:** alur cuti di PRD §7 berjalan end-to-end (E2E #2 & #3 di `12-TESTING-QA`); TC-LV-01..02 lulus.
**Rekomendasi AI:** Sonnet high.

### Tahap 6 — Lembur (`FR-OT`)
- [x] Pengajuan + approval (1–2 level sesuai kondisi)
- [x] Jam lembur aktual = irisan rencana ∩ absen
- [x] Batas harian/mingguan, kelayakan per level

**Exit criteria:** E2E #4 sampai tahap "jam lembur aktual tersimpan"; batas lembur diuji.
**Rekomendasi AI:** Sonnet medium.

### Tahap 7 — Payroll inti (`docs/05`)
- [x] Master komponen, `payroll_settings`, tabel pajak (TER, progresif, PTKP) ber-effective date
- [x] Calculator per komponen: BASIC (proration), T_JAB, T_KIN (faktor default sampai KPI ada), T_ANAK, T_DIK (guard 1×/tahun), OT, absence, BPJS, PPh 21 TER + Desember
- [x] `PayrollInputLoader` + `calculation_snapshot`
- [x] Run state machine DRAFT → CALCULATED → REVIEWED → LOCKED
- [x] Adjustment & pinjaman
- [ ] Verifikasi angka regulasi dengan konsultan pajak/HR (**wajib sebelum tahap ini ditutup**)

**Exit criteria:** semua test §7 dokumen payroll lulus dengan angka hitungan manual; run 1.000 karyawan seed selesai; LOCKED tidak bisa dihitung ulang.
**Rekomendasi AI:** **Opus high** (uang & pajak). Tinjau hasil dengan `/review`.

### Tahap 8 — Payroll output & API → **MVP**
- [x] Publish run, slip gaji PDF (queue), unduh via signed URL
- [x] Export Excel & CSV bank, laporan BPJS & PPh 21
- [x] Audit log lengkap untuk aksi sensitif
- [x] Semua endpoint API P0 diimplementasikan, dokumentasi Scramble, rate limit, token integrasi
- [x] Review keamanan + test IDOR seluruh endpoint P0
- [ ] UAT paralel payroll dengan sistem lama (jika ada data)

**Exit criteria:** E2E #1–#5 lulus; karyawan hanya melihat slip miliknya; TC-SEC-01..03 lulus; deploy staging berhasil.
**Rekomendasi AI:** Sonnet high; security review pakai Opus high.

### Tahap 9 — Perjalanan Dinas (`FR-BT`)
Anggaran, tarif uang harian per level & zona, approval by nominal, uang muka, realisasi, status absen DINAS.
**Exit criteria:** flow bertingkat sesuai nominal diuji; realisasi dengan selisih benar.
**Status:** ✅ selesai (lihat catatan Tahap 9 di bawah).

### Tahap 10 — Kinerja / KPI (`FR-KPI`)
Periode, KPI & bobot, self-assessment → penilaian atasan → kalibrasi HR → final; hubungkan skor ke faktor `T_KIN`.
**Exit criteria:** perubahan kategori KPI mengubah T_KIN pada run berikutnya (test regresi payroll tetap lulus).
**Status:** ✅ selesai (lihat catatan Tahap 10 di bawah).

### Tahap 11 — Dokumen & Pengumuman (`FR-DOC`, `FR-ANN`)
Upload ke bucket private, signed URL, reminder kedaluwarsa; pengumuman bertarget dengan sanitasi HTML dan status dibaca.
**Exit criteria:** TC upload berbahaya ditolak; dokumen tidak bisa diakses lintas karyawan.
**Status:** ✅ selesai (lihat catatan Tahap 11 di bawah).

### Tahap 12 — Rekrutmen & Pelatihan (`FR-REC`, `FR-TRN`)
Requisition (approval), lowongan, halaman karir publik (rate limit + captcha), tahap seleksi, konversi ke karyawan + onboarding; katalog pelatihan, pendaftaran, sertifikasi + reminder.
**Exit criteria:** data kandidat punya retensi/anonimisasi; alur lamaran → karyawan berjalan.
**Status:** ✅ selesai, kecuali matriks kompetensi FR-TRN-05 (lihat catatan Tahap 12).

### Tahap 13 — Hardening & rilis
2FA (HR/payroll/super admin), eskalasi SLA, THR off-cycle, load test (`12-TESTING-QA §5`), backup & uji restore, evaluasi face recognition (ADR-0005), keputusan white-label final (lisensi, nama demo).
**Exit criteria:** checklist `shipping-and-launch`, pentest dasar, restore teruji, dokumentasi pengguna.
**Status:** ✅ kode selesai (lihat catatan Tahap 13). Keputusan pemilik tersisa: ADR-0008, ADR-0009, verifikasi angka regulasi.

---

## 4. Papan status fitur (diperbarui tiap PR)

Legenda: ⬜ belum · 🟦 kerangka (Tahap 1) · 🟨 sedang dikerjakan · ✅ selesai

| Modul | Tahap | Status |
|---|---|---|
| Fondasi (auth, layout, CI) | 0 | ✅ |
| Kerangka semua modul | 1 | ✅ |
| Employee | 2 | ✅ |
| Organization & BOD | 2 | ✅ |
| Approval Engine | 3 | ✅ |
| Attendance | 4 | ✅ |
| Leave | 5 | ✅ |
| Permission | 5 | ✅ |
| Overtime | 6 | ✅ |
| Payroll (hitung) | 7 | 🟨 kode selesai — menunggu verifikasi angka regulasi oleh konsultan pajak/HR |
| Payroll (slip, export) & API | 8 | ✅ (UAT & deploy staging belum) |
| Business Trip | 9 | ✅ |
| Performance | 10 | ✅ |
| Document | 11 | ✅ |
| Announcement | 11 | ✅ |
| Recruitment | 12 | ✅ |
| Training | 12 | ✅ |
| Hardening & rilis | 13 | ⬜ |

### Catatan Tahap 1 (keputusan & penyimpangan dari docs, perlu diputuskan sebelum tahap terkait)
- **Perjalanan dinas (Tahap 9):** ambang approval docs/02 FR-BT-03 vs docs/04 §8 berbeda; seeder sementara ikut docs/04.
- **Approval (Tahap 3):** kondisi lembur "libur ATAU > 3 jam" butuh operator OR (`{"any":[...]}` diseed, `TODO(verify)`); approver akhir MPP sementara role `bod`.
- **Absensi:** tabel `attendances` + `work_location_id`, `check_in/out_distance_m`; status lokasi tambah `LOW_ACCURACY`; `GET /holidays` dibuka untuk semua karyawan; API `/work-locations`, `/work-schedules` ditambahkan (belum ada di docs/08).
- **Payroll:** kode komponen employer (BPJS_KES_C, JHT_C, JP_C, JKK_C, JKM_C) & `is_taxable` potongan `TODO(verify)`; komponen ADJ bertanda +/−; adjustment pakai `payroll.configure` (web & API); tipe hari lembur hanya WORKDAY/REST_DAY (pola 6 hari diputuskan Tahap 7).
- **Rekrutmen:** halaman karir `/careers` dan API `/api/v1/public/jobs*` publik (apply: limiter `public-apply` 5/jam/IP).
- **Dokumen (Tahap 11):** FK `employee_assignments.sk_document_id → documents` ditambahkan via migration baru.
- **Sistem:** `GET/DELETE /integration-tokens` belum ada di docs/08; `/audit-logs` ditambahkan.
- **Tahap 2:** import karyawan sinkron (bukan async/job) — cukup untuk ≤ 5.000 baris; pindah ke queue bila lebih besar. Nonaktif karyawan = status + `end_date` (assignment aktif tidak ditutup otomatis — resolver sudah mengabaikan karyawan non-aktif). FR-EMP-07 (karyawan ajukan perubahan data) belum dibuat.
- **Tahap 3:** kondisi step mendukung `{"any":[…]}`/`{"all":[…]}` (maks 5 tingkat) di samping operator v1. Pembatalan pengajuan APPROVED → CANCEL_PENDING menjalankan ulang flow. Delegasi dievaluasi saat aksi dan tidak berlaku untuk step ROLE. Idempotensi `step` per nomor step (setelah RETURN→RESUBMIT form lama dengan step sama masih diterima). Eskalasi SLA (scheduler) belum dibuat. Notifikasi hanya in-app.
- **Tahap 4:** foto absensi di disk private (`HCMS_ATT_PHOTO_DISK`, default `local`; produksi → S3 Supabase setelah adapter dipasang), diakses lewat route ber-otorisasi (bukan signed URL seperti rules/security.md). Export rekap = CSV (bukan .xlsx). Master lokasi/jadwal/libur memakai id integer (belum ada `public_id`). `Idempotency-Key` belum diterapkan. Koreksi RETURNED tetap dianggap pending (pengajuan baru tanggal sama ditolak → batalkan dulu). Pembatalan koreksi APPROVED tidak memulihkan jam lama.
- **Tahap 5:** status entitas (`leave_requests`, `permission_requests`, `attendance_corrections`, …) dicerminkan otomatis oleh `ApprovalService` (hook `on*` dipanggil sebelum mirror). Hak cuti tahunan penuh begitu masa kerja ≥ `hcms.leave.annual_eligibility_months` (tanpa pro-rata); carry-over default 0 hari, kedaluwarsa 30 Jun (`TODO(verify)` kebijakan perusahaan); rollover via `leave:rollover {tahun}` (terjadwal 1 Jan). Cuti lintas tahun ditolak (ajukan per tahun). Overlap dengan dinas berstatus aktif ditolak. Izin yang disetujui mengubah TELAT/PULANG_CEPAT jadi HADIR untuk seluruh hari (tanpa mencocokkan jam izin). HR memantau izin lewat `leave.view`. FR-PRM-04 (potong tunjangan izin pribadi) ditunda ke Payroll (Tahap 7/8). Notifikasi hanya in-app (email FR-LV-09 belum).
- **Tahap 6:** jabatan `overtime_eligible = false` ditolak saat mengajukan lembur (403 `OVERTIME_NOT_ELIGIBLE`), bukan sekadar tidak dibayar. Batas 4 jam/hari & 18 jam/minggu (minggu ISO Sen–Min) dihitung dari **rencana** pengajuan aktif dan selalu **blok** (tidak ada mode peringatan); berlaku juga di hari libur — `TODO(verify)` PP 35/2021. `actual_minutes` = irisan rencana disetujui ∩ check-in..check-out, disimpan mentah (pembulatan 30 menit di payroll, Tahap 7); dihitung ulang setiap status harian dihitung ulang dan saat approval final; dikosongkan bila lembur dibatalkan.
- **Tahap 7:** lihat docs/05 §8 "Catatan implementasi". Tunjangan jabatan diambil dari setting `allowance.position_by_bod_level` (bukan kolom jabatan/grade). "Upah" untuk lembur, BPJS & potongan alpha = gaji pokok + T_JAB (tanpa aturan 75%). T_DIK & cicilan pinjaman baru dicatat saat LOCK. Run 1.054 karyawan = 13 detik (lokal). Tambahan endpoint `POST /payroll/runs/{id}/reopen` dan `/payroll/loans`.
- **Tahap 8:** export "Excel" = CSV UTF-8 BOM `;` (tanpa library baru); `bank_csv` delimiter `,`. `GET /payslips/{id}/download` → 200 `{url, expires_in}` (signed URL 5 menit), bukan 302. Laporan BPJS & PPh 21 hanya via web. Token integrasi = satu akun layanan (role `integration`, tanpa permission) per token; **ability token belum ditegakkan per endpoint → token integrasi saat ini 403 di semua endpoint modul** (Tahap 13). Nominal gaji di audit log dimasking kecuali `payroll.view`. UAT paralel & deploy staging di luar jangkauan sesi ini.
- **Tahap 9:** uang harian = setting `payroll_settings.business_trip` (`per_diem` per zona DOMESTIC/OVERSEAS × level BOD `0`–`4` + `staff` non-struktural; angka CONTOH DEMO, `TODO(verify)` kebijakan perusahaan), dibaca pada tanggal berangkat; zona = `is_overseas`; level = jabatan utama pemegang. PER_DIEM planned = Σ peserta × hari kalender (pulang−berangkat+1), dihitung server (bukan input). Peserta = pemohon + karyawan aktif lain (maks 20 total, tanpa duplikat); bentrok tanggal dengan cuti PENDING/RETURNED/APPROVED/CANCEL_PENDING atau dinas aktif lain milik peserta → 409, dicek saat simpan dan saat ajukan. Draf & status RETURNED boleh diubah (PATCH menimpa semua field). Ambang approval mengikuti **docs/04 §8** (`total_amount` = `total_budget`; > 10 jt BOD-2, > 50 jt BOD-1, luar negeri BOD, lalu finance); docs/02 FR-BT-03 berbeda dan **belum diputuskan pemilik**. Realisasi: hanya pemohon, status APPROVED, setelah/pada tanggal pulang; satu baris biaya per kategori, `actual_amount` wajib semua kategori, bukti opsional (pdf/jpg/png ≤ 5 MB, disk privat `business-trip-receipts/`, diunduh lewat route ber-Policy); sekali simpan → COMPLETED (tidak bisa diubah/dibatalkan). `settlement` = realisasi − uang muka (positif perusahaan membayar, negatif karyawan mengembalikan); pelunasan/pengembalian dana belum diintegrasikan ke payroll. Laporan FR-BT-06 (web + CSV): `business_trip.manage` (finance) melihat semua, `business_trip.view` dibatasi `Employee::visibleTo`; draf tidak ikut. Unit laporan = unit jabatan utama pemohon saat berangkat. Peserta dibatasi ke scope pemohon atau tim atasan langsungnya (yang menyetujui) — web & API sama; peserta tidak dimintai persetujuan.
- **Tahap 10:** alur TARGET_SETTING → SELF_ASSESSMENT → MANAGER_ASSESSMENT → CALIBRATION → FINAL; review dibuat saat periode dibuka untuk karyawan ACTIVE (reviewer = atasan langsung; HR menggantikan bila tidak ada atasan); karyawan baru ditambah manual (POST reviews). Bobot wajib total 100 (`KPI_WEIGHT_INVALID`); skor item = realisasi/target×100 (LOWER: target/realisasi), batas 0..120, total = Σ skor×bobot/100, integer. Ambang kategori di `payroll_settings.performance` (contoh ISTIMEWA ≥90, BAIK ≥75, CUKUP ≥60; `TODO(verify)` kebijakan). Skor atasan/final disembunyikan dari pemilik sampai FINAL. Bug payroll diperbaiki: `kpi_category` dibaca sebagai enum → kini `->value`. Belum: komentar/catatan kalibrasi, notifikasi.
- **Tahap 11:** dokumen di disk privat `hcms.documents.disk` (pdf/jpg/png ≤ 5 MB, MIME dari isi, nama UUID), upload/hapus hanya HR (`document.manage`), hapus = soft delete (file fisik disimpan untuk audit). Hak baca `Document::scopeReadableBy`: HR semua, pemilik miliknya, atasan hanya kategori `supervisor_categories` milik bawahan; di luar hak → 404. Unduh via signed URL 5 menit + cek hak ulang. Reminder `documents:remind-expiring` H-30/H-7 harian 07:00. Pengumuman: HTML disanitasi whitelist (DOMDocument, tanpa dependency) saat simpan; target `audience {units, bod_levels}` (null = semua) dicocokkan ke jabatan utama + unit induk; dibaca idempotent; HR melihat jumlah pembaca. Belum: lampiran & prioritas pengumuman (tidak ada kolom di skema), paginasi daftar pengumuman karyawan.
- **Tahap 12:** requisition (`recruitment.request`, baru) → approval MPP; lowongan hanya dari requisition APPROVED. Lamaran publik: honeypot + `form_token` terenkripsi (min 3 dtk, maks 180 mnt) + limiter `public-apply`; captcha pihak ketiga **belum** (butuh dependency/kunci). CV PDF ≤ 5 MB (MIME dari isi) di disk privat, consent PDP wajib, kandidat di-dedup per email (lamaran baru menimpa profil & CV kandidat — tanpa verifikasi email, `TODO` keputusan pemilik). Tahap seleksi dicatat di activity log; HIRED (dari OFFERING) → Employee ACTIVE minimal + checklist onboarding (config) dalam satu transaksi; jabatan, gaji, akun dilengkapi HR. `recruitment:anonymize` harian (retensi 365 hari, `TODO(verify)` UU PDP). Pelatihan: katalog (`training.manage`), pendaftaran → approval TRAINING dengan kuota `lockForUpdate` (penuh → 409), hasil + sertifikat (Document CERTIFICATE + Certification), reminder H-60/H-30. Migration baru memperluas CHECK status (RETURNED/CANCELLED/CANCEL_PENDING) untuk requisition & peserta. **Belum:** matriks kompetensi FR-TRN-05 (tidak ada skema), halaman lowongan internal untuk karyawan, edit pelatihan via web.
- **Tahap 13:** 2FA TOTP (RFC 6238, tanpa dependency) wajib untuk `hcms.security.two_factor_roles` (super_admin, hr_admin, payroll_officer, payroll_approver), recovery code sekali pakai, reset oleh super_admin; API login `TWO_FACTOR_REQUIRED/INVALID/SETUP_REQUIRED`. Lockout login tambahan 20/jam per email. Karyawan TERMINATED/INACTIVE → akun dinonaktifkan. Approver ROLE tidak boleh `employee`/`integration`. Eskalasi SLA `approvals:escalate` tiap jam (default 16 jam kerja, `TODO(verify)`): ≥1× SLA reminder, ≥2× SLA pindah ke atasan approver (step ROLE hanya reminder). Token integrasi default-deny + `abilities:` di endpoint baca (employees, attendance summary, payroll run/items). THR = run terpisah (masa kerja ≥12 bln 1× upah tetap, proporsional di bawahnya; PPh selisih TER; `TODO(verify)`). Export payroll menyaring baris BOD tanpa `payroll.lock`. Backup/restore terenkripsi teruji (docs/13 §5), load test lolos (docs/perf-results.md), ADR-0008/0009 (Proposed), panduan pengguna `docs/user-guide/`.
- **Checkpoint Tahap 5–9 (2026-12-21):** suite penuh 557 lulus (2589 assertion) di DB bersih, Pint lulus, `migrate:fresh --seed` OK, `npm run build` OK, smoke Playwright (6 role, mobile) tanpa error selain 403 yang memang sesuai RBAC. Security review modul P0 → perbaikan: remember-me user nonaktif, ubah role diri sendiri, officer+approver satu orang, HR ubah gaji/rekening sendiri, adjustment/pinjaman untuk diri sendiri, slip BOD hanya `payroll.lock`, header keamanan. Sisa (Tahap 13): ability token integrasi, role approver dibatasi, akun karyawan TERMINATED, lockout per email, CSP, filter BOD di export.
- Nama tabel mengikuti docs/07 (`documents`, `training_participants`, `payroll_items`), bukan nama di brief.


## 5. Aturan transisi antar tahap
1. Semua centang tahap selesai, test hijau di CI, dan demo singkat berjalan.
2. Dokumen terkait (`docs/`, ADR) diperbarui jika ada keputusan yang berubah.
3. Papan status §4 dan `config/hcms.php → features` diperbarui.
4. Hutang teknis dicatat sebagai issue, bukan dibawa diam-diam.
5. Baru lanjut ke tahap berikutnya. Jika ada alasan kuat melompat, tulis alasannya di ADR singkat.

## 6. Cara memakai dokumen ini bersama AI agent
Prompt awal tiap sesi:
> "Kerjakan **Tahap N** dari `docs/17-IMPLEMENTATION-STAGES.md`. Baca dokumen yang dirujuk tahap itu saja. Jangan mengerjakan tahap lain. Laporkan status checklist di akhir."

Agent wajib berhenti dan melapor jika pekerjaan menuntut perubahan di luar tahap berjalan.
