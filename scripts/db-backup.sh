#!/usr/bin/env bash
# Backup harian terenkripsi (docs/13 §5). Pakai: DATABASE_URL=... BACKUP_PASSPHRASE=... scripts/db-backup.sh [dir]
# Hasil: <dir>/hcms-YYYYmmddTHHMMSSZ.dump.enc (pg_dump custom format, AES-256 + PBKDF2). Hapus file > 30 hari.
set -euo pipefail
: "${DATABASE_URL:?set DATABASE_URL}" "${BACKUP_PASSPHRASE:?set BACKUP_PASSPHRASE}"
dir="${1:-./backups}"; mkdir -p "$dir"
out="$dir/hcms-$(date -u +%Y%m%dT%H%M%SZ).dump.enc"
pg_dump --format=custom --no-owner --no-privileges "$DATABASE_URL" \
  | openssl enc -aes-256-cbc -salt -pbkdf2 -iter 200000 -pass env:BACKUP_PASSPHRASE -out "$out"
find "$dir" -name 'hcms-*.dump.enc' -mtime +30 -delete
echo "$out"
