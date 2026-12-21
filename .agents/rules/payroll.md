# Rule: Payroll (area paling berisiko — kerjakan dengan hati-hati)

- Baca `docs/05-PAYROLL-CALCULATION.md` sebelum mengubah apa pun.
- Uang = `int` rupiah. DILARANG `float`. Pembulatan eksplisit di satu tempat per komponen.
- Tarif/batas (BPJS, PTKP, TER, lembur, tarif tunjangan) dibaca dari tabel ber-`effective_from`. DILARANG hardcode angka regulasi di kode (kecuali di seeder, dengan komentar sumber + `TODO(verify)`).
- Setiap komponen = class `PayrollComponentCalculator` dengan method murni (input snapshot → output int). Tidak ada query DB di dalam calculator; data disiapkan oleh `PayrollInputLoader`.
- Urutan kalkulasi sesuai §5 dokumen payroll.
- Simpan `calculation_snapshot` per karyawan.
- Run berstatus LOCKED/PUBLISHED immutable → koreksi via `payroll_adjustments` periode berikutnya.
- Tunjangan pendidikan 1×/tahun dijaga constraint `annual_allowance_payments` UNIQUE.
- Setiap perubahan rumus: unit test dengan angka hitungan manual di komentar + test regresi kasus lama.
- Jangan mengarang aturan pajak. Jika regulasi tidak pasti → `TODO(verify): <apa yang harus dicek>` dan laporkan ke pemilik.
- THP negatif → flag, jangan publish.
