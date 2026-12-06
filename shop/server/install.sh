#!/usr/bin/env bash
# First installation on the demo server (as deploy, in /srv/apps/lumi-sklep).
"$(dirname "$0")/make-env.sh"
. "$(dirname "$0")/common.sh"
[ -f build/lumi-shop/vendor/autoload.php ] && [ -f build/a2/lumi-booking/vendor/autoload.php ] || { echo "missing build/ (run make release before copying)" >&2; exit 1; }
docker compose up -d --wait
scripts/wp-install.sh
server/snapshot.sh     # golden state without demo visits: the nightly reset adds them for the current week
wp lumi demo-bookings
for path in / /sklep/ /karta-podarunkowa/ /odstapienie/ /regulamin/ /rezerwacja/; do check_site "$path"; done
echo "installation finished: $SITE_URL"
