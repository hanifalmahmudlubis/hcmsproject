# ADR-0005: Face recognition ditunda ke fase 2
**Status:** Accepted · 2026-12-21

**Konteks:** Face recognition diminta untuk absensi. Data wajah = data biometrik (data pribadi spesifik, UU 27/2022). Implementasi di browser (mis. face-api.js) bisa dimanipulasi dari sisi klien; implementasi server butuh layanan pihak ketiga/ML dan anti-spoofing (liveness).

**Keputusan:** MVP: GPS geofence + foto selfie tersimpan (bukti visual, bisa diaudit) + flag anomali. Fase 2: evaluasi (a) layanan face verification + liveness pihak ketiga, (b) model self-hosted, dengan consent eksplisit, enkripsi template, retensi terbatas, dan opsi non-biometrik bagi yang menolak.

**Konsekuensi:** (+) MVP lebih cepat & risiko legal rendah. (−) Titip absen masih mungkin; dimitigasi dengan audit foto oleh atasan/HR secara sampling.
