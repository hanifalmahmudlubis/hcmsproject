# CLAUDE.md

Instruksi utama ada di **[AGENTS.md](AGENTS.md)** — baca dan ikuti. File ini hanya tambahan khusus Claude Code.

@AGENTS.md

## Khusus Claude Code
- Gunakan **Plan mode** untuk tugas yang menyentuh > 3 file, migration, payroll, atau approval engine.
- Baca hanya file `.agents/rules/*.md` yang relevan dengan tugas (hemat context).
- Pakai pencarian terarah (Grep/Glob) sebelum membaca file besar.
- Setelah selesai, jalankan: `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`, `php artisan test --parallel` — laporkan output nyata.
- Jangan membuat commit/PR kecuali diminta.
- Di akhir jawaban, beri rekomendasi model & effort untuk tugas berikutnya (preferensi pemilik).
