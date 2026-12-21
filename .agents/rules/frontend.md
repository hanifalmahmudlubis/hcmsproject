# Rule: Frontend (Blade + Livewire + Tailwind)

- Ikuti `docs/16-DESIGN-SYSTEM.md`. Pakai komponen `x-ui.*`; buat komponen baru hanya jika belum ada.
- Livewire memanggil Action/Service — tidak ada query/aturan bisnis di component.
- Setiap halaman data: loading, empty, error state.
- Form: label eksplisit, pesan error per field, tombol submit disabled + spinner saat proses (cegah double submit).
- Teks lewat `__()`; format uang `Rp 7.500.000`, tanggal lokal Indonesia.
- Status pakai `x-ui.badge` dengan mapping tunggal.
- Mobile-first untuk halaman karyawan; input font ≥ 16px.
- Aksesibilitas: kontras AA, fokus terlihat, `aria-label` untuk tombol ikon, modal fokus trap.
- Jangan mengirim data sensitif ke JS/Alpine state yang tidak diperlukan.
- Warna primer dari CSS variable (white-label), bukan hardcode hex di view.
