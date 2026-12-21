# ADR-0006: Approval engine generik sequential
**Status:** Accepted · 2026-12-21

**Konteks:** ≥ 7 jenis pengajuan dengan pola approval mirip; hierarki BOD s/d BOD-4.

**Keputusan:** Satu engine (`approval_flows`, `approval_flow_steps`, `approval_requests`, `approval_actions`) dengan step sequential, tipe approver DIRECT_SUPERIOR / SUPERIOR_AT_LEVEL / ROLE / USER, kondisi JSON sederhana. Approver di-resolve saat step aktif.

**Alternatif:** Package workflow/BPMN — terlalu umum, kurva belajar tinggi. Hardcode per modul — duplikasi & inkonsisten.

**Konsekuensi:** (+) aturan approval bisa diubah tanpa deploy. (−) tidak mendukung parallel approval; tambahkan tipe step baru jika benar-benar dibutuhkan.
