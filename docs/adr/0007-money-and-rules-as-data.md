# ADR-0007: Uang sebagai integer rupiah, aturan payroll sebagai data ber-effective date
**Status:** Accepted · 2026-12-21

**Konteks:** Tarif BPJS, PPh 21, batas upah berubah tiap tahun; float menghasilkan error pembulatan.

**Keputusan:** Nominal `bigint` rupiah. Tarif/batas di tabel dengan `effective_from`. Rumus di class PHP (Strategy) per komponen — **bukan** formula string yang dievaluasi. Hasil kalkulasi menyimpan snapshot input.

**Konsekuensi:** (+) reproducible, teruji, aman. (−) Rumus baru butuh deploy kode (diterima: rumus payroll harus dites).
