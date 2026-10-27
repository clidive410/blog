#!/usr/bin/env bash
# Run ON the server: dumps the database and archives wp-content.
#   /srv/clidive/blog/scripts/backup.sh
# Keeps the last 7 backups in /srv/clidive/backups.
set -euo pipefail
OUT=/srv/clidive/backups
STAMP=$(date +%Y%m%d-%H%M%S)
mkdir -p "$OUT"

DB=$(docker ps -q -f name=clidive_db -f status=running | head -1)
WP=$(docker ps -q -f name=clidive_wordpress -f status=running | head -1)
[ -n "$DB" ] && [ -n "$WP" ] || { echo "db/wordpress containers not running" >&2; exit 1; }

docker exec "$DB" sh -c 'mariadb-dump -uroot -p"$(cat /run/secrets/db_root_password)" --single-transaction wordpress' \
  | gzip > "$OUT/db-$STAMP.sql.gz"
docker exec "$WP" tar czf - -C /var/www/html wp-content > "$OUT/wp-content-$STAMP.tgz"

ls -t "$OUT"/db-*.sql.gz        | tail -n +8 | xargs -r rm --
ls -t "$OUT"/wp-content-*.tgz   | tail -n +8 | xargs -r rm --
ls -lh "$OUT"
