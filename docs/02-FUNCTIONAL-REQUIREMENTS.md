# 02 — Functional Requirements (per modul)

Format ID: `FR-<MODUL>-<nomor>`. AC = Acceptance Criteria (Given/When/Then ringkas).

---

## M1. Employee Management (P0)

| ID | Requirement |
|---|---|
| FR-EMP-01 | HR dapat membuat, mengubah, menonaktifkan karyawan (status INACTIVE/TERMINATED + `end_date`; tidak hard delete) |
| FR-EMP-02 | Data inti: NIK karyawan (nomor induk perusahaan, unik), NIK KTP (16 digit, terenkripsi), nama, tempat/tgl lahir, jenis kelamin, agama, status nikah, alamat, telepon, email kantor |
| FR-EMP-03 | Data kepegawaian: status (tetap/PKWT/outsourcing/magang), tanggal masuk, tanggal pengangkatan, jabatan, unit, grade, lokasi kerja, atasan langsung (diturunkan dari jabatan, bisa override) |
| FR-EMP-04 | Data payroll: gaji pokok, rekening bank, NPWP, status PTKP (TK/0…K/3), no. BPJS Kesehatan & Ketenagakerjaan |
| FR-EMP-05 | Data keluarga: pasangan & anak (nama, tgl lahir, status sekolah, jenjang) — dipakai untuk tunjangan anak & pendidikan dan PTKP |
| FR-EMP-06 | Riwayat jabatan/mutasi/promosi tersimpan sebagai histori (effective date), bukan menimpa |
| FR-EMP-07 | Karyawan dapat melihat profil sendiri & mengajukan perubahan data pribadi (alamat, telepon, keluarga) → divalidasi HR |
| FR-EMP-08 | Import karyawan massal dari Excel/CSV dengan validasi per baris & laporan error |
| FR-EMP-09 | Pencarian & filter (nama, NIK, unit, level, status) dengan pagination |

**AC FR-EMP-06:** Given karyawan dipromosikan per 1 Maret, When HR menyimpan mutasi, Then jabatan aktif berubah mulai 1 Maret, riwayat lama tetap ada, dan payroll Februari memakai jabatan lama.

## M2. Organization Management (P0)

| ID | Requirement |
|---|---|
| FR-ORG-01 | CRUD unit organisasi berbentuk tree (Direktorat → Divisi → Departemen → Bagian → Seksi; nama level konfigurable) |
| FR-ORG-02 | CRUD jabatan (position): nama, unit, level BOD (0–4) atau non-struktural, jabatan atasan (parent position) |
| FR-ORG-03 | Satu jabatan struktural diisi maksimal 1 karyawan definitif; boleh ada Plt/Pjs (pejabat sementara) dengan tanggal berlaku |
| FR-ORG-04 | Visualisasi bagan organisasi (org chart) per unit |
| FR-ORG-05 | Fungsi `atasanLangsung(employee)` dan `atasanPadaLevel(employee, BOD-n)` tersedia sebagai service (dipakai approval) |
| FR-ORG-06 | Perubahan struktur memakai effective date; pengajuan yang sedang berjalan tetap ke approver lama kecuali di-reassign HR |

Detail aturan: **03-ORGANIZATION-BOD**.

## M3. Attendance (P0; face recognition P2)

| ID | Requirement |
|---|---|
| FR-ATT-01 | Karyawan check-in & check-out via web; sistem mencatat waktu server (bukan waktu device) |
| FR-ATT-02 | GPS: koordinat + akurasi dikirim; dicek terhadap geofence lokasi kerja (radius meter, bisa > 1 lokasi) |
| FR-ATT-03 | Di luar geofence: tetap bisa absen dengan status `OUTSIDE_AREA` + alasan wajib, ditandai untuk ditinjau HR/atasan (konfigurable: blok atau izinkan) |
| FR-ATT-04 | Foto selfie wajib saat absen (konfigurable), disimpan di Supabase Storage (private bucket) |
| FR-ATT-05 | Jadwal kerja/shift: jam masuk, jam pulang, toleransi telat, hari kerja; assign per karyawan/unit |
| FR-ATT-06 | Status harian otomatis: HADIR, TELAT, PULANG_CEPAT, ALPHA, CUTI, IZIN, SAKIT, DINAS, LIBUR |
| FR-ATT-07 | Kalender libur nasional & cuti bersama (diinput HR per tahun) |
| FR-ATT-08 | Koreksi absen (lupa absen) diajukan karyawan → approval atasan |
| FR-ATT-09 | Rekap bulanan per karyawan/unit; export Excel |
| FR-ATT-10 | Cegah double check-in di hari yang sama (idempotent) |
| FR-ATT-11 | (P2) Face recognition: verifikasi wajah terhadap foto referensi dengan consent; lihat ADR-0005 |
| FR-ATT-12 | Job harian (scheduler) menandai ALPHA bagi yang tidak absen & tidak punya cuti/izin/dinas |

**AC FR-ATT-02:** Given lokasi kantor radius 150 m, When karyawan check-in dengan jarak 120 m dan akurasi ≤ 50 m, Then status lokasi `INSIDE_AREA`.

## M4. Leave Management (P0)

| ID | Requirement |
|---|---|
| FR-LV-01 | Jenis cuti konfigurable: Cuti Tahunan, Sakit (dengan surat dokter bila > N hari), Cuti Besar, Melahirkan, Menikah, Duka, Ibadah, Izin Tanpa Upah, dll |
| FR-LV-02 | Tiap jenis: kuota/tahun, memotong saldo atau tidak, butuh lampiran, berbayar/tidak, maks hari per pengajuan |
| FR-LV-03 | Saldo cuti tahunan dihitung per tahun (default 12 hari setelah 12 bulan kerja — sesuai UU Ketenagakerjaan; konfigurable) dengan carry-over & expired konfigurable |
| FR-LV-04 | Hitung hari cuti = hari kerja saja (exclude libur & akhir pekan sesuai jadwal) |
| FR-LV-05 | Validasi: tidak tumpang tindih dengan cuti lain/dinas, saldo cukup, tanggal tidak di masa lalu (kecuali sakit) |
| FR-LV-06 | Alur default: Employee → Atasan langsung → HR → APPROVED/REJECTED |
| FR-LV-07 | Karyawan bisa membatalkan selama status masih PENDING; setelah APPROVED pembatalan butuh approval |
| FR-LV-08 | Saldo dipotong saat final APPROVED (reserve saat PENDING agar tidak double-submit) |
| FR-LV-09 | Notifikasi (in-app + email) ke approver berikutnya & pemohon setiap perubahan status |
| FR-LV-10 | Kalender cuti tim untuk atasan |

**AC FR-LV-08:** Given saldo 10, When ajukan 3 hari, Then saldo tersedia 7 (reserved 3); When REJECTED, Then saldo kembali 10.

## M5. Permission Management (P0)

| ID | Requirement |
|---|---|
| FR-PRM-01 | Jenis izin: keluar kantor sementara (jam), keperluan pribadi, keperluan dinas (dalam kota, < 1 hari) |
| FR-PRM-02 | Field: tanggal, jam mulai–selesai, alasan, tujuan, lampiran opsional |
| FR-PRM-03 | Approval: atasan langsung (HR hanya monitoring, konfigurable) |
| FR-PRM-04 | Izin pribadi > batas jam/bulan dapat memotong tunjangan/kehadiran (konfigurable) |
| FR-PRM-05 | Izin disetujui menyesuaikan status absen (tidak dianggap pulang cepat) |

## M6. Overtime (P0)

| ID | Requirement |
|---|---|
| FR-OT-01 | Pengajuan lembur (sebelum lembur — rencana) berisi tanggal, jam rencana, alasan/pekerjaan |
| FR-OT-02 | Approval atasan langsung; lembur > N jam/hari atau di hari libur butuh 2 level (konfigurable) |
| FR-OT-03 | Jam lembur aktual = irisan rencana disetujui dengan absen aktual (check-out) — tidak boleh melebihi rencana |
| FR-OT-04 | Batas lembur: maks 4 jam/hari & 18 jam/minggu (PP 35/2021 — verifikasi), sistem memperingatkan/blok |
| FR-OT-05 | Kelayakan lembur per level (umumnya level manajerial tidak mendapat upah lembur — konfigurable per level) |
| FR-OT-06 | Nominal lembur dihitung di payroll run (lihat 05-PAYROLL) |

## M7. Business Trip (P1)

| ID | Requirement |
|---|---|
| FR-BT-01 | Pengajuan: tujuan (kota/negara), maksud, tanggal berangkat/pulang, transport, akomodasi, peserta (bisa > 1 karyawan) |
| FR-BT-02 | Anggaran: uang harian (per diem per level & zona tujuan dari master tarif), transport, hotel, lain-lain |
| FR-BT-03 | Approval berjenjang by nominal (contoh default: ≤ 10 jt → atasan; ≤ 50 jt → BOD-1; > 50 jt → BOD; luar negeri → BOD) — konfigurable |
| FR-BT-04 | Uang muka (advance) & realisasi/pertanggungjawaban dengan upload bukti; selisih dikembalikan/dibayar |
| FR-BT-05 | Status absen hari dinas otomatis DINAS |
| FR-BT-06 | Laporan perjalanan dinas per unit & periode |

## M8. Payroll (P0)

| ID | Requirement |
|---|---|
| FR-PAY-01 | Master komponen gaji: earning/deduction, fixed/variable, taxable/non-taxable, rumus/tipe hitung |
| FR-PAY-02 | Komponen default: Gaji Pokok, Tunjangan Jabatan, Tunjangan Kinerja, Tunjangan Anak, Tunjangan Pendidikan (1x/tahun), Lembur, Potongan BPJS, PPh 21, Potongan Lain (pinjaman, absen) |
| FR-PAY-03 | Payroll period bulanan dengan cut-off absen konfigurable (misal 21–20) |
| FR-PAY-04 | Payroll run: DRAFT → CALCULATED → REVIEWED → LOCKED → PUBLISHED; hitung ulang hanya sebelum LOCKED |
| FR-PAY-05 | Proration untuk karyawan masuk/keluar di tengah periode |
| FR-PAY-06 | Slip gaji PDF per karyawan; karyawan hanya bisa melihat slip miliknya setelah PUBLISHED |
| FR-PAY-07 | Rincian perhitungan tersimpan per baris (snapshot input + hasil) untuk audit & reproduksi |
| FR-PAY-08 | Koreksi setelah LOCKED dilakukan sebagai adjustment di periode berikutnya |
| FR-PAY-09 | Export: rekap payroll (Excel), file transfer bank (CSV), laporan BPJS, laporan PPh 21 |
| FR-PAY-10 | THR (Tunjangan Hari Raya) sebagai run terpisah (off-cycle) — P1 |

Rumus detail: **05-PAYROLL-CALCULATION**.

## M9. Approval Engine (P0)

| ID | Requirement |
|---|---|
| FR-APV-01 | Flow approval dikonfigurasi per jenis pengajuan (tanpa ubah kode) |
| FR-APV-02 | Tipe step: atasan langsung, atasan pada level BOD-n, role (HR/Payroll), user spesifik |
| FR-APV-03 | Kondisi step: berdasarkan nominal, jumlah hari, jenis, level pemohon |
| FR-APV-04 | Aksi: APPROVE, REJECT (catatan wajib), RETURN (kembalikan untuk revisi), CANCEL (oleh pemohon) |
| FR-APV-05 | Delegasi approver dalam rentang tanggal |
| FR-APV-06 | Eskalasi otomatis jika tidak diproses dalam SLA (default 2 hari kerja) ke atasan approver |
| FR-APV-07 | Pemohon tidak boleh meng-approve pengajuannya sendiri; jika atasan = diri sendiri (misal BOD), lompat ke level berikutnya |
| FR-APV-08 | Riwayat approval lengkap & immutable |

Detail: **04-APPROVAL-WORKFLOW**.

## M10. Performance Management (P1)

| ID | Requirement |
|---|---|
| FR-KPI-01 | Periode penilaian (semester/tahunan) |
| FR-KPI-02 | KPI per jabatan/individu: nama, bobot (total 100%), target, satuan, polaritas (makin tinggi/rendah makin baik) |
| FR-KPI-03 | Tahap: penetapan target → self-assessment → penilaian atasan → kalibrasi HR → final |
| FR-KPI-04 | Skor akhir → kategori (misal Istimewa/Baik/Cukup/Kurang) → faktor tunjangan kinerja |
| FR-KPI-05 | Riwayat penilaian per karyawan |

## M11. Recruitment (P2)

| ID | Requirement |
|---|---|
| FR-REC-01 | Permintaan tenaga kerja oleh unit → approval |
| FR-REC-02 | Lowongan publik (halaman karir) & internal |
| FR-REC-03 | Lamaran: data kandidat, CV (upload), status tahapan (screening, tes, interview, medical, offering) |
| FR-REC-04 | Kandidat diterima → konversi jadi employee + checklist onboarding |
| FR-REC-05 | Data kandidat ditolak dihapus/anonimisasi setelah masa retensi (UU PDP) |

## M12. Training & Development (P2)

| ID | Requirement |
|---|---|
| FR-TRN-01 | Katalog pelatihan (internal/eksternal), jadwal, kuota, biaya |
| FR-TRN-02 | Pendaftaran karyawan → approval atasan |
| FR-TRN-03 | Kehadiran & hasil pelatihan; upload sertifikat |
| FR-TRN-04 | Sertifikasi dengan tanggal kedaluwarsa + reminder (penting untuk sertifikasi teknis/aviasi) |
| FR-TRN-05 | Matriks kompetensi per jabatan vs kompetensi karyawan (gap) |

## M13. Document Management (P1)

| ID | Requirement |
|---|---|
| FR-DOC-01 | Upload dokumen per karyawan: kategori (Kontrak, SK, Sertifikat, Ijazah, KTP, lainnya), nomor, tanggal, berlaku s/d |
| FR-DOC-02 | File di private bucket; akses via signed URL berumur pendek |
| FR-DOC-03 | Hak akses: pemilik (read), HR (CRUD), atasan (read kategori tertentu, konfigurable) |
| FR-DOC-04 | Reminder dokumen kedaluwarsa (kontrak PKWT, sertifikat) |
| FR-DOC-05 | Validasi tipe file (PDF/JPG/PNG), ukuran maks (default 5 MB), nama file di-random |

## M14. Announcement (P1)

| ID | Requirement |
|---|---|
| FR-ANN-01 | HR/role tertentu membuat pengumuman: judul, isi (rich text tersanitasi), lampiran, periode tayang |
| FR-ANN-02 | Target: semua, unit tertentu, level tertentu |
| FR-ANN-03 | Pin & prioritas; tanda sudah dibaca |

## M15. Public API (P0 inti)

| ID | Requirement |
|---|---|
| FR-API-01 | Semua fitur karyawan & approval tersedia via `/api/v1` |
| FR-API-02 | Autentikasi: Sanctum personal access token (user) & token integrasi (service account) dengan abilities/scope |
| FR-API-03 | Rate limit per token |
| FR-API-04 | Dokumentasi OpenAPI otomatis (Scramble) |
| FR-API-05 | Webhook keluar (P2): event `leave.approved`, `payroll.published`, dll |

## M16. Audit & Notification (P0)

| ID | Requirement |
|---|---|
| FR-AUD-01 | Audit log: aktor, aksi, entitas, before/after (tanpa data rahasia), IP, waktu |
| FR-NTF-01 | Notifikasi in-app (database) + email (queue) untuk event approval & payroll |
