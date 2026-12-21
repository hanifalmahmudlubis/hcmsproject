# Rule: Security

- Setiap aksi: authentication + **authorization (Policy)** + **scope data** (`visibleTo($user)`). Menyembunyikan tombol di UI BUKAN kontrol akses.
- Data di luar scope → 404 (bukan 403) agar keberadaan data tidak bocor.
- Mass assignment: pakai `$request->validated()`; `$fillable` eksplisit; jangan `$guarded = []`.
- Upload: validasi `mimes` + `mimetypes` + `max`; simpan ke disk `supabase` (private) dengan nama UUID; unduh lewat signed URL ≤ 5 menit setelah Policy check.
- HTML dari user (pengumuman) disanitasi allowlist; Blade selalu `{{ }}`, `{!! !!}` hanya untuk HTML yang sudah disanitasi.
- Rahasia hanya di `.env`/secret manager. Jangan log password, token, NIK, rekening, foto, isi slip.
- Supabase: tidak memakai anon/service key di klien; semua tabel RLS enabled (test `TC-SEC-02`).
- Rate limit login, API, form publik.
- Super admin ≠ otomatis boleh melihat gaji (separation of duties).
- Data biometrik/kesehatan/gaji = sensitif (UU PDP): butuh dasar pemrosesan, minimisasi, retensi.
- Jangan menonaktifkan CSRF, validasi TLS, atau Policy "sementara".
