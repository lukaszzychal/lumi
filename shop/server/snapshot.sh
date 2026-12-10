#!/usr/bin/env bash
# Saves the golden state (database + uploads) that server/demo-reset.sh restores. Take it only of a clean state:
# right after installation, or after a deployment that followed a reset.
. "$(dirname "$0")/common.sh"
umask 077
mkdir -p "$GOLDEN"
# Caches must not become part of the golden state: WooCommerce cached "0 shipping methods" during installation, and
# every reset restored a checkout without delivery. Rate-limit counters go too.
wp transient delete --all > /dev/null
docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb-dump -u "$DB_USER" --single-transaction "$DB_NAME" < /dev/null > "$GOLDEN/db.sql.new"
docker compose exec -T wordpress sh -c 'mkdir -p wp-content/uploads && tar -C wp-content -cf - uploads' < /dev/null > "$GOLDEN/uploads.tar.new"
tail -1 "$GOLDEN/db.sql.new" | grep -q 'Dump completed' || { echo "incomplete database dump" >&2; exit 1; }
mv "$GOLDEN/db.sql.new" "$GOLDEN/db.sql"
mv "$GOLDEN/uploads.tar.new" "$GOLDEN/uploads.tar"
echo "golden state saved"
