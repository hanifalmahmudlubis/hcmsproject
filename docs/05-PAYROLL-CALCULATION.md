# 05 — Payroll Calculation Spec

> ⚠️ **Disclaimer:** Tarif BPJS, PPh 21, batas upah, dan aturan lembur di bawah adalah **referensi per pengetahuan saat penulisan** dan dapat berubah. Semua angka disimpan di tabel `payroll_settings` / `tax_tables` dengan `effective_from`, **bukan di kode**. Wajib diverifikasi dengan konsultan pajak/HR legal sebelum produksi.

## 1. Prinsip
1. **Deterministik:** input sama → output sama. Semua input disnapshot ke `payroll_items.calculation_snapshot` (JSON).
2. **Uang = integer rupiah** (`bigint`), tanpa float. Pembulatan eksplisit per komponen (default: `round half up` ke rupiah).
3. **Effective dating:** setiap tarif punya `effective_from`; payroll memakai tarif yang berlaku pada akhir periode.
4. **LOCKED = immutable.** Koreksi lewat adjustment periode berikutnya.
5. Komponen = data (tabel), rumus = class PHP terdaftar (Strategy). Tidak memakai `eval` / formula string bebas (risiko keamanan & sulit dites).

## 2. Siklus payroll run

```mermaid
stateDiagram-v2
  [*] --> DRAFT: buat periode
  DRAFT --> CALCULATED: calculate (queue job)
  CALCULATED --> CALCULATED: recalculate
  CALCULATED --> REVIEWED: review payroll officer
  REVIEWED --> LOCKED: approve (manager payroll / BOD-1 SDM)
  LOCKED --> PUBLISHED: publish slip
  REVIEWED --> CALCULATED: kembalikan
```

Periode: bulanan. Cut-off data absen/lembur default tanggal 21 bulan lalu s/d 20 bulan ini (konfigurable).

## 3. Komponen default

| Kode | Nama | Tipe | Kena pajak | Frekuensi |
|---|---|---|---|---|
| BASIC | Gaji Pokok | Earning, fixed | Ya | Bulanan |
| T_JAB | Tunjangan Jabatan | Earning, fixed per position/grade | Ya | Bulanan |
| T_KIN | Tunjangan Kinerja | Earning, variable | Ya | Bulanan |
| T_ANAK | Tunjangan Anak | Earning, variable | Ya | Bulanan |
| T_DIK | Tunjangan Pendidikan | Earning, variable | Ya | 1×/tahun |
| OT | Upah Lembur | Earning, variable | Ya | Bulanan |
| BPJS_KES_E | BPJS Kesehatan (karyawan) | Deduction | Pengurang? (lihat §8) | Bulanan |
| JHT_E | JHT (karyawan) | Deduction | Pengurang bruto | Bulanan |
| JP_E | JP (karyawan) | Deduction | Pengurang bruto | Bulanan |
| PPH21 | PPh 21 | Deduction | — | Bulanan |
| ABSENCE | Potongan Alpha | Deduction | Mengurangi bruto | Bulanan |
| LOAN | Cicilan Pinjaman | Deduction | Tidak | Bulanan |
| ADJ | Adjustment koreksi | Earning/Deduction | Tergantung | Ad hoc |

Kontribusi perusahaan (BPJS employer, JKK, JKM) dihitung & disimpan sebagai **employer cost** (tidak memotong gaji), sebagian menjadi penambah bruto pajak.

## 4. Rumus

### 4.1 Gaji pokok & proration
```
hari_kerja_periode = jumlah hari kerja di periode (sesuai jadwal & kalender libur)
hari_aktif        = hari kerja saat karyawan berstatus aktif
BASIC = gaji_pokok × hari_aktif / hari_kerja_periode   (penuh jika aktif sepanjang periode)
```

### 4.2 Tunjangan Kinerja (asumsi A5)
```
T_KIN = tarif_dasar_tukin[grade] × faktor_kinerja[kategori_kpi] × faktor_kehadiran
faktor_kinerja    : Istimewa 1.20, Baik 1.00, Cukup 0.80, Kurang 0.50   (konfigurable)
faktor_kehadiran  : 1 − (jumlah_alpha × potongan_per_alpha%)            (konfigurable, min 0)
kategori_kpi      : hasil penilaian periode terakhir yang FINAL; default "Baik" bila belum ada
```

### 4.3 Tunjangan Anak (asumsi A4)
```
anak_layak = anak dengan status tanggungan, usia < batas_usia (default 21; 25 jika masih kuliah), belum menikah, belum bekerja
T_ANAK = min(count(anak_layak), max_anak[default 3]) × tarif_per_anak
```

### 4.4 Tunjangan Pendidikan — 1× per tahun (asumsi A3)
```
Dibayar hanya jika bulan periode == bulan_bayar_tunjangan_pendidikan (default Juli, tahun ajaran baru)
anak_sekolah = anak_layak dengan jenjang ∈ {SD, SMP, SMA, D3/S1}
T_DIK = Σ tarif_pendidikan[jenjang]  untuk anak_sekolah (maks max_anak)
Guard: unique (employee_id, tahun, komponen T_DIK) → tidak bisa dibayar 2× setahun
```

### 4.5 Lembur (referensi PP 35/2021 — verifikasi)
```
upah_sebulan = gaji_pokok + tunjangan_tetap     (bila tunjangan tetap ada; jika upah pokok + tunjangan tetap < 75% total, gunakan 75% total upah — cek aturan berlaku)
upah_per_jam = upah_sebulan / 173

Hari kerja biasa:
  jam ke-1        : 1.5 × upah_per_jam
  jam ke-2 dst    : 2   × upah_per_jam

Hari istirahat/libur resmi (5 hari kerja/minggu):
  jam ke-1 s/d 8  : 2 × upah_per_jam
  jam ke-9        : 3 × upah_per_jam
  jam ke-10 s/d 12: 4 × upah_per_jam
```
Multiplier disimpan di tabel `overtime_rules` (untuk pola 6 hari kerja berbeda). Hanya level dengan `overtime_eligible = true`.
Jam lembur dibulatkan ke bawah per 30 menit (konfigurable).

### 4.6 BPJS (referensi — verifikasi tarif & batas upah tahun berjalan)

| Program | Karyawan | Perusahaan | Dasar & batas |
|---|---|---|---|
| BPJS Kesehatan | 1% | 4% | Upah, batas atas Rp12.000.000 |
| JHT | 2% | 3,7% | Upah |
| JP (Jaminan Pensiun) | 1% | 2% | Upah, batas atas **berubah tiap tahun** (simpan di tabel) |
| JKK | — | 0,24%–1,74% (sesuai tingkat risiko; manufaktur pesawat perlu cek kelompok risiko) | Upah |
| JKM | — | 0,3% | Upah |

### 4.7 PPh 21 (referensi skema TER — PP 58/2023 & PMK 168/2023, berlaku sejak 2024)
```
Masa Januari–November:
  bruto_bulan = semua earning taxable + premi JKK, JKM, BPJS Kes yang dibayar perusahaan
  PPh21 = bruto_bulan × tarif_TER(kategori A/B/C dari PTKP, bruto_bulan)

Masa Desember (atau bulan terakhir bekerja):
  bruto_setahun − biaya_jabatan (5%, maks 6.000.000/thn) − iuran JHT & JP karyawan setahun
  = neto_setahun − PTKP = PKP (dibulatkan ke bawah ribuan)
  PPh21_setahun = tarif progresif Pasal 17 (5%,15%,25%,30%,35%)
  PPh21_Desember = PPh21_setahun − Σ PPh21 Jan–Nov
```
- Kategori TER: A (TK/0, TK/1, K/0), B (TK/2, TK/3, K/1, K/2), C (K/3).
- Tabel TER disimpan lengkap di `tax_ter_rates` (seed dari lampiran PP 58/2023).
- Metode: **gross** (pajak ditanggung karyawan) default; gross-up/net sebagai opsi P2.
- Karyawan tanpa NPWP: cek ketentuan terbaru (NIK sebagai NPWP) sebelum menerapkan tarif tambahan.

### 4.8 Potongan alpha
```
ABSENCE = (gaji_pokok + tunjangan_tetap) / hari_kerja_periode × jumlah_alpha     (konfigurable)
```

### 4.9 Take home pay
```
total_earning   = Σ earning
total_deduction = Σ deduction (termasuk PPH21, iuran karyawan, pinjaman)
THP = total_earning − total_deduction      (assert THP ≥ 0; jika negatif → flag, tidak publish)
```

## 5. Urutan kalkulasi (penting — ada dependensi)
1. Load snapshot: data karyawan, jabatan, keluarga, absen, lembur approved, KPI final, adjustment.
2. Earning fixed (BASIC, T_JAB) + proration.
3. Earning variable (T_KIN, T_ANAK, T_DIK, OT).
4. Potongan absensi.
5. BPJS (karyawan & perusahaan).
6. PPh 21 (butuh hasil 2–5).
7. Deduction lain (pinjaman).
8. THP + validasi.

## 6. Slip gaji (PDF)
Isi: identitas perusahaan (dari config), periode, NIK, nama, jabatan, unit, rincian earning & deduction, THP, info kontribusi perusahaan (opsional), nomor dokumen.
- Generate via queue setelah PUBLISHED, simpan di private bucket `payslips/{year}/{month}/{uuid}.pdf`.
- Akses via signed URL (5 menit) hanya oleh pemilik & role payroll.
- Opsional (P1): PDF dikunci password (tgl lahir/NIK) — hati-hati, ini proteksi lemah; signed URL + login tetap kontrol utama.

## 7. Test wajib (contoh)
| Kasus | Ekspektasi |
|---|---|
| Karyawan masuk tgl 15 | BASIC terproration |
| 4 anak, max 3 | T_ANAK = 3 × tarif |
| Bulan Juli | T_DIK terbayar; run Juli ulang setelah lock → tidak dobel |
| Lembur 3 jam hari kerja | 1.5h + 2h + 2h upah per jam |
| Gaji > batas BPJS Kes | Iuran pakai batas atas |
| Desember | PPh21 = tahunan − Σ Jan–Nov (bisa negatif → lebih bayar, ditangani sesuai aturan) |
| Payroll LOCKED lalu recalculate | Ditolak 409 |

## 8. Catatan implementasi (Tahap 7)
Kode: `app/Domain/Payroll/Calculators/*` (murni, satu class per komponen, urutan `PayrollCalculator::ORDER`), `Services/PayrollInputLoader` (satu-satunya query), `Services/PayrollRunService` (state machine), aritmetika `App\Support\Money` (integer, round half up). Tarif di `PayrollSettingSeeder` — **semua `TODO(verify)`**.

| Topik | Keputusan sementara (perlu konfirmasi pemilik/konsultan) |
|---|---|
| Format tarif | Persen sebagai string desimal (`"3.7"`) di `payroll_settings`; `tax_ter_rates.rate` & `tax_progressive_rates.rate` dalam persen |
| Bracket TER | `min_income`..`max_income` inklusif (batas bawah = batas atas sebelumnya + 1) |
| Upah (lembur/BPJS/alpha) | gaji pokok + T_JAB penuh (tidak diprorata); aturan 75% belum |
| T_JAB | setting `allowance.position_by_bod_level` untuk jabatan struktural |
| T_KIN | tidak diprorata untuk karyawan baru; faktor kehadiran = 1 − alpha × % |
| T_ANAK / T_DIK | usia dihitung per akhir periode; D3/S1 = "masih kuliah"; maks anak = anak tertua dulu |
| Bruto pajak | earning kena pajak − ABSENCE + JKK + JKM + BPJS Kes perusahaan |
| Desember | juga dipakai untuk bulan terakhir kerja (end_date di periode); PPh negatif (lebih bayar) dicatat apa adanya + flag `PPH21_OVERPAID` |
| THP negatif | flag `NEGATIVE_THP`; run tidak bisa di-LOCK |
| T_DIK & pinjaman | dicatat/dikurangi saat LOCK (bukan saat hitung) |
| Tanpa NPWP, gross-up, kelompok risiko JKK | belum diterapkan |

## 9. Catatan implementasi THR (Tahap 13C, FR-PAY-10)
THR = run terpisah `type=THR` (maks. satu per periode; run REGULAR tetap satu per periode). Kalkulator: `ThrAllowance` + `ThrTax` (`PayrollCalculator::THR_ORDER`, tanpa BPJS/BASIC). Semua angka **TODO(verify)** Permenaker 6/2016 & PMK 168/2023.

| Topik | Keputusan sementara |
|---|---|
| Tanggal acuan | setting `thr.reference_date` (opsional) atau akhir periode |
| Masa kerja | bulan penuh (floor) dari `join_date` ke tanggal acuan |
| Nominal | ≥ 12 bln → 1 × upah tetap (basic + T_JAB penuh); 1–<12 bln → upah tetap × bulan/12 (round half up); < 1 bln → 0 dan item tidak dibuat |
| PPh 21 | TER(bruto reguler periode + THR) − PPh 21 reguler periode, minimum 0. Reguler diambil dari item run REGULAR periode yang sama (apa pun statusnya); bila belum ada, dihitung saat itu (`regular_source` = `RUN`/`ESTIMATE` di snapshot). Run reguler yang dihitung ulang setelah THR → hitung ulang THR |
| Desember | run THR tetap selisih TER; PPh tahunan run reguler Desember memasukkan bruto & PPh run THR berstatus LOCKED/PUBLISHED periode yang sama lewat YTD |
| Export | baris karyawan BOD (`position.bod_level` ≠ null) hanya muncul untuk user ber-`payroll.lock` |
