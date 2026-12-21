# 16 — Design System

Stack UI: **Tailwind CSS** + komponen Blade (`resources/views/components/ui/*`) + Livewire. Tidak memakai library UI berat; komponen dibuat sekali lalu dipakai ulang.

## 1. Brand (white-label)
Warna primer **tidak hardcode**: diambil dari `company_settings.primary_color` → CSS variable `--color-primary`. Tailwind memakai `rgb(var(--color-primary) / <alpha-value>)`.

Default (netral, tidak meniru brand perusahaan mana pun):

| Token | Nilai | Pemakaian |
|---|---|---|
| `primary-600` | `#1E4FA3` | Tombol utama, link, aktif |
| `primary-50` | `#EEF3FB` | Latar highlight |
| `gray-900` | `#111827` | Teks utama |
| `gray-600` | `#4B5563` | Teks sekunder |
| `gray-200` | `#E5E7EB` | Border |
| `gray-50` | `#F9FAFB` | Latar halaman |
| `success-600` | `#15803D` | APPROVED, HADIR |
| `warning-600` | `#B45309` | PENDING, TELAT |
| `danger-600` | `#B91C1C` | REJECTED, ALPHA, error |
| `info-600` | `#0369A1` | DINAS, info |

Semua kombinasi teks/latar harus lulus kontras WCAG AA (cek saat mengganti warna white-label; tolak warna primer yang gagal kontras dengan putih).

## 2. Tipografi
- Font: **Inter** (self-host, fallback `system-ui`). Angka tabel: `font-variant-numeric: tabular-nums`.
- Skala: `text-xs 12` · `text-sm 14` (default tabel) · `text-base 16` (default form mobile — mencegah zoom iOS) · `text-lg 18` · `text-xl 20` · `text-2xl 24` (judul halaman).
- Bobot: 400 teks, 500 label, 600 judul.

## 3. Spacing, radius, elevasi
- Spacing kelipatan 4px (Tailwind default).
- Radius: `rounded-md` (6px) input/tombol, `rounded-lg` (8px) card.
- Shadow: hanya `shadow-sm` untuk card, `shadow-lg` untuk modal/drawer.

## 4. Layout
- Desktop: sidebar kiri 256px (collapsible) + topbar (pencarian, notifikasi, profil) + konten max-width 1280px.
- Mobile (< 768px): topbar + **bottom navigation** 5 item: Beranda, Absen, Ajukan, Inbox, Profil.
- Breakpoint: `sm 640`, `md 768`, `lg 1024`, `xl 1280`.

## 5. Komponen inti
| Komponen | Varian / aturan |
|---|---|
| `x-ui.button` | primary, secondary, danger, ghost; size sm/md/lg; state loading (spinner + disabled) |
| `x-ui.input`, `select`, `textarea`, `date`, `file` | label wajib, hint, error message di bawah field |
| `x-ui.badge` | status → warna + teks (mapping tunggal di `StatusBadge` agar konsisten) |
| `x-ui.card` | header, body, footer |
| `x-ui.table` | sortable header, sticky header, pagination, empty state, skeleton |
| `x-ui.modal`, `x-ui.drawer` | fokus trap, ESC menutup, kembali fokus ke pemicu |
| `x-ui.alert` | success, warning, danger, info |
| `x-ui.stepper` | payroll run, rekrutmen |
| `x-ui.stat` | angka + label + tren (dashboard) |
| `x-ui.empty-state` | ikon, judul, deskripsi, CTA |
| `x-ui.approval-timeline` | riwayat approval vertikal |
| `x-ui.money` | format `Rp 7.500.000`, rata kanan di tabel |

## 6. Mapping status → badge
| Status | Warna | Label |
|---|---|---|
| DRAFT | gray | Draf |
| PENDING | warning | Menunggu |
| RETURNED | info | Perlu Revisi |
| APPROVED | success | Disetujui |
| REJECTED | danger | Ditolak |
| CANCELLED | gray | Dibatalkan |
| HADIR / TELAT / ALPHA / CUTI / DINAS | success / warning / danger / info / info | |

## 7. Ikon & ilustrasi
Heroicons (outline 24px, solid 20px untuk tombol kecil). Ikon selalu disertai label atau `aria-label`.

## 8. Chart (dashboard)
Library: Chart.js (ringan). Maks 1 warna primer + abu-abu untuk pembanding; jangan pakai > 5 kategori warna dalam satu chart; sertakan tabel data alternatif untuk aksesibilitas.

## 9. Konten
- Tombol: kata kerja ("Ajukan Cuti", "Setujui", "Kunci Payroll").
- Pesan error: apa yang salah + cara memperbaiki ("Saldo cuti tersisa 2 hari. Kurangi tanggal atau pilih jenis cuti lain.").
- Hindari jargon teknis ke user akhir (tidak menampilkan "422", "exception").
