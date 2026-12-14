#!/usr/bin/env bash
# First installation on the demo server (as deploy, in /srv/apps/lumi-aplikacja), after A2 is running.
# Copied before: docker-compose.a2.yml, docker-compose.server.yml, server/, build/ (from make release).
. "$(dirname "$0")/common.sh"
[ -f build/lumi-client/vendor/autoload.php ] && [ -f build/site/index.html ] && [ -f build/csp.caddy ] || { echo "missing build/ (run make release before copying)" >&2; exit 1; }
server/make-env.sh
a2 up -d --wait                       # recreates the A2 WordPress with the plugin mounted and the LUMI_* settings
wp plugin activate lumi-client
wp lumi-client demo-data
docker compose up -d --wait
check_app /logowanie
(cd "$A2_DIR" && server/snapshot.sh)  # the A2 golden state now includes the A4 tables and demo accounts
echo "installation finished; next: Caddy site file, then https://lumi-aplikacja.lukaszzychal.dev"
