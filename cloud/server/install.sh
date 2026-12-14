#!/usr/bin/env bash
# First installation on the demo server (as deploy, in /srv/apps/lumi-cloud). Builds the image, starts the stack,
# creates the schema and the demo data, and checks the public pages.
"$(dirname "$0")/make-env.sh"
. "$(dirname "$0")/common.sh"
docker network inspect proxy > /dev/null 2>&1 || { echo "missing docker network 'proxy' (Caddy)" >&2; exit 1; }
docker compose build app
docker compose up -d --wait postgres redis mailpit
docker compose up -d app queue scheduler
artisan lumi:demo-reset
for path in /up /logowanie /robots.txt; do check_site "$path"; done
echo "installation finished: $APP_URL"
