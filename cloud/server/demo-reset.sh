#!/usr/bin/env bash
# Nightly reset to the golden state (Portfolio360 docs/DEMO-RESET.md): fresh schema and seed with dates relative to
# today, empty Redis (queue, cache, sessions) and no export files. Mailpit has no volume, so a restart empties it.
# Entry for /etc/demo-reset/projects.conf: lumi-cloud|/srv/apps/lumi-cloud|server/demo-reset.sh
. "$(dirname "$0")/common.sh"
# No scheduled reminders or queued exports while the tables are rebuilt.
docker compose stop queue scheduler > /dev/null 2>&1
trap 'docker compose start queue scheduler > /dev/null 2>&1' EXIT
artisan lumi:demo-reset
docker compose restart mailpit > /dev/null 2>&1
check_site /logowanie
echo "reset OK"
