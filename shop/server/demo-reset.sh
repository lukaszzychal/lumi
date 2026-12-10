#!/usr/bin/env bash
# Restores the golden state: visitors' orders, gift cards, withdrawals, bookings and e-mails disappear
# (Portfolio360 docs/DEMO-RESET.md). Destructive for demo data only. Runs nightly from ops/demo-reset.
. "$(dirname "$0")/common.sh"
[ -s "$GOLDEN/db.sql" ] && [ -s "$GOLDEN/uploads.tar" ] || { echo "missing golden state in $GOLDEN" >&2; exit 1; }
db() { docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb -u "$DB_USER" "$@"; }
# No scheduled jobs while the tables are dropped and loaded: a run in between cached "no shipping methods".
docker compose stop cron > /dev/null 2>&1
trap 'docker compose start cron > /dev/null 2>&1' EXIT
tables=$(db -N -e "SELECT CONCAT('DROP TABLE IF EXISTS \`', table_name, '\`;') FROM information_schema.tables WHERE table_schema='$DB_NAME'" < /dev/null)
printf 'SET FOREIGN_KEY_CHECKS=0;\n%s\n' "$tables" | cat - "$GOLDEN/db.sql" | db "$DB_NAME"
docker compose exec -T wordpress sh -c 'rm -rf wp-content/uploads && tar -C wp-content -xf - && chown -R www-data:www-data wp-content/uploads' < "$GOLDEN/uploads.tar"
docker compose restart mailpit > /dev/null 2>&1 # no volume: a restart empties the test mailbox
wp lumi demo-bookings  # visits for the current week
wp lumi-shop seed      # the demo promotion's price history is dated from today again
# A visitor's request during the load can cache the same; start from fresh caches.
wp transient delete --all > /dev/null
check_site /sklep/
echo "reset OK"
