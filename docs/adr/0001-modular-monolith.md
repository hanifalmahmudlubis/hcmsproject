# ADR-0001: Modular monolith Laravel, web + API berbagi Service layer
**Status:** Accepted · 2026-12-21

**Konteks:** Butuh web UI dan REST API untuk integrasi. Developer tunggal. Domain (absen, cuti, payroll) saling bergantung erat.

**Keputusan:** Satu aplikasi Laravel, modul per domain di `app/Domain/*`. Controller Web (Blade/Livewire) dan Controller API (`/api/v1`) sama-sama tipis dan memanggil Action/Service yang sama.

**Alternatif:**
- *SPA (Vue/React) + API murni:* API otomatis "dites" oleh frontend, tapi 2 codebase & state management tambahan → lebih lambat untuk 1 orang.
- *Microservices:* biaya operasional & konsistensi data tinggi tanpa kebutuhan skala.

**Konsekuensi:** (+) satu sumber logika, cepat dikembangkan. (−) disiplin boundary antar modul harus dijaga lewat review. Jika kelak butuh SPA/mobile, API v1 sudah tersedia.
