#!/usr/bin/env bash
# Update after copying a new build/: plugin first (its schema upgrades itself), then the static app.
. "$(dirname "$0")/common.sh"
(cd "$A2_DIR" && server/demo-reset.sh)  # clean A2 state before a new golden snapshot
a2 up -d --wait
wp eval 'Lumi\Client\Wp\Schema::maybeUpgrade();'
wp lumi-client demo-data
docker compose up -d --wait --force-recreate
check_app /logowanie
(cd "$A2_DIR" && server/snapshot.sh)
echo "update finished"
