# Rule: Git

- Jangan commit/push/PR kecuali diminta pemilik.
- Branch: `feat/<modul>-<ringkas>`, `fix/<ringkas>`, `chore/<ringkas>`, `docs/<ringkas>`.
- Conventional Commits: `feat(payroll): add child allowance calculator`.
- Satu commit = satu perubahan logis. PR kecil dengan deskripsi: apa, kenapa, cara test, risiko.
- Cek `git status` sebelum edit; jangan menimpa perubahan pemilik yang belum di-commit.
- DILARANG: force push, reset --hard, rebase branch bersama, hapus branch — tanpa instruksi eksplisit.
- Jangan commit `.env`, kredensial, dump DB, file besar, `vendor/`, `node_modules/`.
