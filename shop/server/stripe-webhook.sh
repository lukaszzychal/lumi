#!/usr/bin/env bash
# Creates the Stripe TEST webhook endpoint for this site (once) and stores its signing secret in .env without printing
# it. Needs STRIPE_TEST_SECRET_KEY (sk_test_…) in .env. Then restarts WordPress so it reads the secret, and saves the
# golden state. Run on the server: server/stripe-webhook.sh
. "$(dirname "$0")/common.sh"
case "${STRIPE_TEST_SECRET_KEY:-}" in sk_test_*) ;; *) echo "STRIPE_TEST_SECRET_KEY in .env must be a test key (sk_test_…)" >&2; exit 1 ;; esac
case "${STRIPE_TEST_PUBLISHABLE_KEY:-}" in pk_test_*) ;; *) echo "STRIPE_TEST_PUBLISHABLE_KEY in .env must be a test key (pk_test_…)" >&2; exit 1 ;; esac
url="${SITE_URL}/?wc-api=wc_stripe"
api() { curl -sS --fail-with-body -K - "$@" <<< "user = \"${STRIPE_TEST_SECRET_KEY}:\""; } # key via stdin, not in process arguments

existing=$(api https://api.stripe.com/v1/webhook_endpoints?limit=100 | jq -r --arg u "$url" '.data[] | select(.url == $u) | .id' | head -1)
if [ -n "$existing" ] && grep -q '^STRIPE_TEST_WEBHOOK_SECRET=whsec_' .env; then
  echo "webhook endpoint already exists ($existing) and .env has its secret; nothing changed"
  exit 0
fi
if [ -n "$existing" ]; then
  # The secret is shown only at creation; without it in .env, replace the endpoint.
  api -X DELETE "https://api.stripe.com/v1/webhook_endpoints/$existing" > /dev/null
fi
events=(payment_intent.succeeded payment_intent.payment_failed payment_intent.processing payment_intent.requires_action
  payment_intent.amount_capturable_updated charge.succeeded charge.failed charge.captured charge.refunded
  charge.refund.updated charge.dispute.created charge.dispute.closed review.opened review.closed)
args=(-d "url=$url" -d "description=Lumi A3 shop demo (Portfolio360)")
for e in "${events[@]}"; do args+=(-d "enabled_events[]=$e"); done
response=$(api -X POST https://api.stripe.com/v1/webhook_endpoints "${args[@]}")
id=$(jq -r '.id' <<< "$response")
secret=$(jq -r '.secret' <<< "$response")
case "$secret" in whsec_*) ;; *) echo "Stripe did not return a webhook secret" >&2; exit 1 ;; esac
umask 077
grep -v '^STRIPE_TEST_WEBHOOK_SECRET=' .env > .env.new
printf 'STRIPE_TEST_WEBHOOK_SECRET=%s\n' "$secret" >> .env.new
mv .env.new .env
unset secret response
echo "webhook endpoint $id created for $url; secret stored in .env"
# common.sh exported the old (empty) value; a shell variable would win over .env, so drop it before Compose reads .env.
unset STRIPE_TEST_WEBHOOK_SECRET
docker compose up -d --wait > /dev/null 2>&1
server/snapshot.sh
