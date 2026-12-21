#!/usr/bin/env bash
# Restore backup ke database KOSONG target (jangan ke produksi tanpa rencana). Pakai: TARGET_DATABASE_URL=... BACKUP_PASSPHRASE=... scripts/db-restore.sh file.dump.enc
set -euo pipefail
: "${TARGET_DATABASE_URL:?set TARGET_DATABASE_URL}" "${BACKUP_PASSPHRASE:?set BACKUP_PASSPHRASE}"
file="${1:?file backup}"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass env:BACKUP_PASSPHRASE -in "$file" \
  | pg_restore --no-owner --no-privileges --exit-on-error --dbname="$TARGET_DATABASE_URL"
echo "restored $file"
