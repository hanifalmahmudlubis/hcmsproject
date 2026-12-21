# Checklist sebelum menyatakan "selesai"

- [ ] Acceptance criteria dari docs terpenuhi
- [ ] Tidak ada perubahan di luar scope
- [ ] Validasi input (FormRequest) & output (Resource)
- [ ] Policy + scope data; test 403/404 ada
- [ ] Transaksi + lock untuk operasi saldo/approval/payroll
- [ ] Tidak ada float untuk uang, tidak ada angka regulasi hardcode
- [ ] Tabel baru: RLS enabled, index FK, constraint invariant
- [ ] Tidak ada rahasia/data sensitif di kode atau log
- [ ] N+1 dicek; list ber-pagination
- [ ] UI: loading/empty/error state, aksesibilitas dasar
- [ ] `pint --test`, `phpstan`, `pest` dijalankan — hasil dilaporkan jujur
- [ ] Docs/ADR diperbarui jika kontrak/aturan berubah
- [ ] Laporan: file diubah, alasan, cara test manual, risiko & yang belum diverifikasi
