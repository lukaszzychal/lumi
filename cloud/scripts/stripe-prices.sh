#!/usr/bin/env bash
# Finds or creates the three monthly plan prices in Stripe TEST mode (by lookup key, idempotent) and writes their ids
# to .env as STRIPE_PRICE_START|SALON|SIEC. Needs STRIPE_SECRET=sk_test_… in .env. Used locally (make stripe-prices)
# and on the server (server/stripe-sandbox.sh). The key goes to Stripe via stdin, never as a process argument.
set -euo pipefail
cd "$(dirname "$0")/.."
secret=$(grep -E '^STRIPE_SECRET=' .env | tail -1 | cut -d= -f2- | tr -d '"')
case "$secret" in sk_test_*) ;; *) echo "STRIPE_SECRET in .env must be a test key (sk_test_…); see README, \"Płatności testowe\"" >&2; exit 1 ;; esac
command -v jq > /dev/null || { echo "jq is required" >&2; exit 1; }
api() { curl -sS --fail-with-body -K - "$@" <<< "user = \"${secret}:\""; }

set_env() { # name value: replace one line of .env, keep the rest
  umask 077
  grep -v "^$1=" .env > .env.new || true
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
unset secret
echo "plan prices ready in .env (test mode)"
