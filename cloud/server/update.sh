#!/usr/bin/env bash
# Rolls out new code that was copied into /srv/apps/lumi-cloud. Keeps the previous image as lumi-cloud-app:previous,
# so docs/DEPLOY.md "Wycofanie" can switch back without a rebuild. Demo data is rebuilt (the schema may have changed).
. "$(dirname "$0")/common.sh"
if docker image inspect lumi-cloud-app:current > /dev/null 2>&1; then
  docker tag lumi-cloud-app:current lumi-cloud-app:previous
fi
docker compose build app
docker compose up -d --force-recreate app queue scheduler
artisan lumi:demo-reset
for path in /up /logowanie; do check_site "$path"; done
echo "update finished: $APP_URL"
