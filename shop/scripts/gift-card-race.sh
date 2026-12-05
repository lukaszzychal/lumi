#!/usr/bin/env bash
# Race test for gift cards (ADR 0003): N parallel visits try to spend the same 200 zł card, 80 zł each.
# Expected: exactly two visits are paid in full, the third gets the last 40 zł, the rest are rejected,
# and the card ends at 0 zł, never below.
set -euo pipefail
cd "$(dirname "$0")/.."
N="${1:-6}"
wp() { docker compose run --rm -T wpcli "$@"; }

CARD="$(wp eval '
  Lumi\Shop\Wp\GiftCardStore::maybeUpgrade();
  global $wpdb;
  $code = (new Lumi\Shop\Wp\GiftCardStore())->issue(0, 999000000 + random_int(1, 999999), 1, 20000, "race@example.invalid", "Race");
  echo $wpdb->get_var($wpdb->prepare("SELECT id FROM " . Lumi\Shop\Wp\GiftCardStore::cards() . " WHERE code_hash = %s", $code->hash(Lumi\Shop\Wp\GiftCardStore::secret())));
' 2>/dev/null | tail -1)"
TMP="$(mktemp -d)"
for i in $(seq 1 "$N"); do
  ( docker compose run --rm -T -v "$PWD/tests/integration/gift-card-race.php":/tmp/race.php wpcli eval-file /tmp/race.php "$CARD" "race-visit-$i" 8000 > "$TMP/out.$i" 2>&1 ) &
done
wait
PAID="$(cat "$TMP"/out.* | grep -o '^SETTLED [0-9]*' | awk '{s+=$2} END {print s+0}')"
SETTLED="$(cat "$TMP"/out.* | grep -c '^SETTLED' || true)"
REJECTED="$(cat "$TMP"/out.* | grep -c '^REJECTED' || true)"
OTHER="$(cat "$TMP"/out.* | grep -v -E '^(SETTLED|REJECTED)' | grep -v -E '^\s*$' | head -3 || true)"
LEFT="$(wp eval "echo (new Lumi\Shop\Wp\GiftCardStore())->ledger(${CARD})->available();" 2>/dev/null | tail -1)"
wp eval "global \$wpdb; \$wpdb->delete(Lumi\Shop\Wp\GiftCardStore::lines(), ['card_id' => ${CARD}]); \$wpdb->delete(Lumi\Shop\Wp\GiftCardStore::cards(), ['id' => ${CARD}]);" >/dev/null 2>&1
rm -rf "$TMP"
echo "processes: $N, settled: $SETTLED (paid from card: $PAID gr), rejected: $REJECTED, left on card: $LEFT gr"
[ -n "$OTHER" ] && echo "other output: $OTHER"
[ "$PAID" = "20000" ] && [ "$LEFT" = "0" ] && [ "$SETTLED" = "3" ] && [ "$((SETTLED + REJECTED))" = "$N" ] && echo "GIFT CARD RACE OK" || { echo "GIFT CARD RACE FAILED"; exit 1; }
