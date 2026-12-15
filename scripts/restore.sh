#!/usr/bin/env bash
# Replaces the production data with a backup.
# Usage: scripts/restore.sh backups/database-<date>.sql.gz backups/uploads-<date>.tar.gz
set -euo pipefail

database="$(realpath "${1:?Missing database backup}")"
uploads="$(realpath "${2:?Missing photo backup}")"
cd "$(dirname "$0")/.."
compose=(docker compose -f compose.prod.yaml --env-file .env.prod)

read -r -p "This replaces the current data of the shop. Type 'restore' to continue: " answer
[ "$answer" = restore ] || exit 1

gunzip -c "$database" | "${compose[@]}" exec -T database sh -c \
    'MYSQL_PWD=$MYSQL_PASSWORD exec mysql -uedena edena_plants'
"${compose[@]}" exec -T api tar -xz -C public <"$uploads"
echo "Restored."
