# Panduan Payroll

Pemisahan tugas: **Payroll Officer** (`payroll.manage`/`configure`) menyiapkan dan menghitung; **Payroll Approver** (`payroll.lock`/`publish`) mengunci dan mempublikasikan. Satu orang sebaiknya tidak memegang keduanya. Super Admin tidak otomatis melihat gaji.

## Alur run gaji
Status: **DRAFT → CALCULATED → REVIEWED → LOCKED → PUBLISHED**.

1. **Periode**: buat di `/payroll/runs/create` (data absen/lembur dihitung dengan cut-off tanggal 21 bulan lalu s/d 20 bulan ini).
2. **Run**: buat run untuk periode (officer), lalu **Hitung** (`calculate`). Daftar run: `/payroll/runs`; detail: `/payroll/runs/{id}`; rincian per karyawan: `/payroll/items/{id}`.
3. **Review** (officer): tandai REVIEWED setelah memeriksa angka.
4. **Kembalikan** (*reopen*): officer (perbaikan) atau approver (menolak sebelum kunci) dapat mengembalikan REVIEWED ke CALCULATED.
5. **Kunci** (approver): LOCKED, angka tidak bisa berubah.
6. **Publikasi** (approver): PUBLISHED, slip muncul di `/payslips` karyawan.

## Data pendukung (officer, `payroll.configure`)
- Komponen gaji: `/payroll/components` (kode, tipe, kena pajak).
- Setting (tarif BPJS, PTKP, uang harian dinas, ambang kategori kinerja, dll., berlaku per tanggal): `/payroll/settings`.
- Adjustment (penambahan/pengurangan manual, bertanda +/−): `/payroll/adjustments`.
- Pinjaman karyawan (potongan cicilan): `/payroll/loans` (`payroll.manage`).
- Perhatian: sebagian angka bawaan (uang harian, ambang kinerja) hanyalah contoh; verifikasi dengan kebijakan perusahaan dan konsultan pajak/HR sebelum dipakai produksi.

## Ekspor & laporan (`payroll.export`)
- Ekspor dari halaman run (`/payroll/runs/{id}/export?format=...`): `xlsx` (berisi CSV UTF-8 dengan pemisah `;`, bukan berkas .xlsx asli), `bank_csv` (pemisah `,`), `bpjs`, `pph21`.
- Laporan BPJS & PPh 21: `/payroll/reports`.
- Nominal gaji di audit log disembunyikan kecuali Anda punya `payroll.view`.

## THR
THR dijalankan sebagai run terpisah dari gaji bulanan. Alurnya sama (hitung, review, kunci, publikasi); halaman pembuatannya mengikuti rilis fitur tersebut.

## Belum tersedia
- Pelunasan/pengembalian selisih dinas ke payroll.
- Potongan tunjangan izin pribadi (FR-PRM-04).
- UAT paralel & staging belum dilakukan.
