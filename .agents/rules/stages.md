# Rule: Tahapan kerja

Sumber: `docs/17-IMPLEMENTATION-STAGES.md`.

- Tanyakan/baca **tahap yang sedang berjalan** (papan status §4) sebelum mulai. Kerjakan hanya tahap itu.
- Jangan mengimplementasikan logika modul dari tahap berikutnya "sekalian". Boleh menyiapkan antarmuka yang dibutuhkan, tetapi tanpa logika.
- Tahap 1 (kerangka): endpoint stub mengembalikan `501 NOT_IMPLEMENTED`; halaman stub menampilkan badge "Dalam pengembangan". **Dilarang** menampilkan data palsu seolah-olah nyata.
- Saat sebuah fitur selesai: ubah status di `config/hcms.php → features`, perbarui papan §4, hapus stub-nya.
- Pekerjaan yang butuh perubahan di luar tahap berjalan → berhenti, laporkan, tunggu keputusan.
- Tahap tidak ditutup sebelum seluruh exit criteria terpenuhi dan test hijau; laporkan jujur bila ada yang belum.
