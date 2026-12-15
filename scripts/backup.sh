#!/usr/bin/env bash
# Saves the production database and the uploaded photos, and keeps the last 14 days.
# Usage: scripts/backup.sh [folder]
set -euo pipefail
cd "$(dirname "$0")/.."

folder="${1:-backups}"
stamp="$(date +%Y-%m-%d-%H%M%S)"
compose=(docker compose -f compose.prod.yaml --env-file .env.prod)

# The dumps contain personal data: only their owner can read them.
umask 077
mkdir -p "$folder"

# A single transaction gives a consistent copy without blocking the shop.
"${compose[@]}" exec -T database sh -c \
    'MYSQL_PWD=$MYSQL_PASSWORD exec mysqldump -uedena --single-transaction --no-tablespaces edena_plants' \
    | gzip >"$folder/database-$stamp.sql.gz"
"${compose[@]}" exec -T api tar -cz -C public uploads >"$folder/uploads-$stamp.tar.gz"

find "$folder" -name 'database-*.sql.gz' -mtime +14 -delete
find "$folder" -name 'uploads-*.tar.gz' -mtime +14 -delete
echo "Saved $folder/database-$stamp.sql.gz and $folder/uploads-$stamp.tar.gz"
