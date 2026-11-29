#!/usr/bin/env bash
# First installation on the demo server (as deploy, in /srv/apps/lumi-rezerwacje).
"$(dirname "$0")/make-env.sh"
. "$(dirname "$0")/common.sh"
[ -f build/lumi-booking/vendor/autoload.php ] || { echo "missing build/lumi-booking (run make release before copying)" >&2; exit 1; }
docker compose up -d --wait
scripts/wp-install.sh
wp lumi demo-user
server/snapshot.sh
wp lumi demo-bookings
for path in / /rezerwacja/ /odwolanie/ /polityka-prywatnosci/; do check_site "$path"; done
echo "installation finished: $SITE_URL"
