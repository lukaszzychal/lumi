#!/usr/bin/env bash
# Prepares the Stripe TEST sandbox for this site (idempotent): three monthly prices found or created by lookup key,
# and the webhook endpoint ${APP_URL}/stripe/webhook. Price ids and the signing secret go to .env without being printed.
# Needs STRIPE_SECRET (sk_test_…) and STRIPE_KEY (pk_test_…) in .env. Run on the server: server/stripe-sandbox.sh
. "$(dirname "$0")/common.sh"
case "${STRIPE_SECRET:-}" in sk_test_*) ;; *) echo "STRIPE_SECRET in .env must be a test key (sk_test_…)" >&2; exit 1 ;; esac
case "${STRIPE_KEY:-}" in pk_test_*) ;; *) echo "STRIPE_KEY in .env must be a test key (pk_test_…)" >&2; exit 1 ;; esac
api() { curl -sS --fail-with-body -K - "$@" <<< "user = \"${STRIPE_SECRET}:\""; } # key via stdin, not in process arguments

set_env() { # name value: replace one line of .env
  umask 077
  grep -v "^$1=" .env > .env.new
  printf '%s=%s\n' "$1" "$2" >> .env.new
  mv .env.new .env
}

# Plans and prices mirror App\Domain\Billing\Plan (grosze, monthly).
for plan in "start:Start:9900" "salon:Salon:24900" "siec:Sieć:69000"; do
  IFS=: read -r key name amount <<< "$plan"
  lookup="lumi_cloud_${key}_monthly"
  price=$(api -G https://api.stripe.com/v1/prices -d "lookup_keys[]=$lookup" -d active=true | jq -r '.data[0].id // empty')
  if [ -z "$price" ]; then
    price=$(api -X POST https://api.stripe.com/v1/prices -d currency=pln -d "unit_amount=$amount" \
      -d "recurring[interval]=month" -d "lookup_key=$lookup" -d "product_data[name]=Lumi Cloud $name" | jq -r '.id')
  fi
  case "$price" in price_*) ;; *) echo "no price for $lookup" >&2; exit 1 ;; esac
  set_env "STRIPE_PRICE_$(tr '[:lower:]' '[:upper:]' <<< "$key")" "$price"
done
echo "prices ready"

url="${APP_URL}/stripe/webhook"
existing=$(api "https://api.stripe.com/v1/webhook_endpoints?limit=100" | jq -r --arg u "$url" '.data[] | select(.url == $u) | .id' | head -1)
if [ -n "$existing" ] && grep -q '^STRIPE_WEBHOOK_SECRET=whsec_' .env; then
  echo "webhook endpoint already exists ($existing) and .env has its secret"
else
  # The secret is shown only at creation; without it in .env, replace the endpoint.
  [ -n "$existing" ] && api -X DELETE "https://api.stripe.com/v1/webhook_endpoints/$existing" > /dev/null
  events=(customer.subscription.created customer.subscription.updated customer.subscription.deleted
    customer.updated customer.deleted invoice.payment_succeeded invoice.payment_action_required)
  args=(-d "url=$url" -d "description=Lumi A5 cloud demo (Portfolio360)")
  for e in "${events[@]}"; do args+=(-d "enabled_events[]=$e"); done
  response=$(api -X POST https://api.stripe.com/v1/webhook_endpoints "${args[@]}")
  secret=$(jq -r '.secret' <<< "$response")
  case "$secret" in whsec_*) ;; *) echo "Stripe did not return a webhook secret" >&2; exit 1 ;; esac
  set_env STRIPE_WEBHOOK_SECRET "$secret"
  unset secret response
  echo "webhook endpoint created for $url; secret stored in .env"
fi
# common.sh exported the old values; a shell variable would win over .env, so drop them before Compose reads .env.
unset STRIPE_WEBHOOK_SECRET STRIPE_PRICE_START STRIPE_PRICE_SALON STRIPE_PRICE_SIEC
docker compose up -d --force-recreate app queue scheduler > /dev/null 2>&1
check_site /logowanie
