# ADR-0008: Evaluasi face recognition (Tahap 13) — tetap ditunda
**Status:** Proposed · 2026-12-21 (menunggu keputusan pemilik)

**Konteks:** ADR-0005 menunda face recognition dan meminta evaluasi di fase hardening. Kebutuhan: mencegah titip absen. Kondisi saat ini: geofence GPS + selfie tersimpan + flag anomali, foto bisa diaudit atasan/HR.

**Evaluasi:**
- (a) Layanan face verification + liveness pihak ketiga: paling akurat & ada anti-spoofing, tetapi data biometrik keluar ke vendor (UU 27/2022 PDP: data pribadi spesifik → perlu DPIA, perjanjian pemrosesan, lokasi data), biaya per verifikasi, dan dependency + kunci API baru.
- (b) Model self-hosted (embedding wajah di server): data tetap di infrastruktur sendiri, tetapi butuh layanan ML terpisah (Python/GPU atau CPU lambat), liveness sulit dibuat andal, dan tim tunggal harus memeliharanya.
- (c) Tetap tanpa biometrik + audit sampling foto: tanpa risiko biometrik; titip absen hanya dideteksi, tidak dicegah.

**Rekomendasi:** tetap (c) untuk rilis pertama. Pilih (a) hanya bila klien mewajibkan, dengan syarat: consent eksplisit per karyawan, opsi non-biometrik bagi yang menolak, template terenkripsi, retensi terbatas, DPIA disetujui legal klien. Implementasi sebagai adapter di `RecordAttendance` (verifikasi sebelum simpan), bukan di browser.

**Konsekuensi:** tidak ada perubahan kode sekarang; keputusan final di tangan pemilik/klien.
