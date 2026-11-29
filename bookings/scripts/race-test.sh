#!/usr/bin/env bash
# Test wyścigu: N równoległych procesów próbuje zająć te same sloty u tej samej osoby.
# Oczekiwanie: dokładnie jeden WIN, reszta LOSE, w bazie tylko sloty zwycięzcy (ADR 0002, kryterium sukcesu z BRIEF).
set -euo pipefail
cd "$(dirname "$0")/.."
N="${1:-8}"
STAFF=999001
START="2030-01-07 09:00"   # UTC; tylko dane testowe (poniedziałek), sprzątane przed i po teście
wp() { docker compose run --rm -T wpcli "$@"; }
db() { wp db query "$1" --skip-column-names 2>/dev/null | tail -n +1; }

wp eval 'global $wpdb; $wpdb->query("DELETE FROM " . $wpdb->prefix . "lumi_slots WHERE staff_id = 999001");' >/dev/null 2>&1
TMP="$(mktemp -d)"
for i in $(seq 1 "$N"); do
  ( wp eval-file wp-content/plugins/lumi-booking/tests/integration/race-claim.php "$STAFF" "$START" 90 > "$TMP/out.$i" 2>&1 ) &
done
wait
WIN=$(cat "$TMP"/out.* | grep -c '^WIN$' || true)
LOSE=$(cat "$TMP"/out.* | grep -c '^LOSE$' || true)
OTHER=$(cat "$TMP"/out.* | grep -v -E '^(WIN|LOSE)$' | grep -v -E '^\s*$' | head -3 || true)
SLOTS=$(wp eval 'global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM " . $wpdb->prefix . "lumi_slots WHERE staff_id = 999001");' 2>/dev/null | tail -1)
wp eval 'global $wpdb; $wpdb->query("DELETE FROM " . $wpdb->prefix . "lumi_slots WHERE staff_id = 999001");' >/dev/null 2>&1
rm -rf "$TMP"
echo "procesów: $N, WIN: $WIN, LOSE: $LOSE, slotów w bazie po teście: $SLOTS (oczekiwane: 1 WIN, 3 sloty dla 90 min)"
[ -n "$OTHER" ] && echo "inne wyjście: $OTHER"
[ "$WIN" = "1" ] && [ "$((WIN + LOSE))" = "$N" ] && [ "$SLOTS" = "3" ] && echo "RACE TEST OK" || { echo "RACE TEST FAILED"; exit 1; }
