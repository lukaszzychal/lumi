#!/usr/bin/env bash
# Local only: gets the webhook signing secret of `stripe listen` for the shop's test key and stores it in .env.
# Prints nothing secret. The key is read from .env and refused unless it is a test key.
set -euo pipefail
cd "$(dirname "$0")/.."
key="$(grep -E '^STRIPE_TEST_SECRET_KEY=' .env | cut -d= -f2-)"
case "${key}" in sk_test_*|rk_test_*) ;; *) echo "STRIPE_TEST_SECRET_KEY is not a test key" >&2; exit 1 ;; esac
secret="$(STRIPE_API_KEY="${key}" stripe listen --print-secret)"
case "${secret}" in whsec_*) ;; *) echo "stripe listen did not return a webhook secret" >&2; exit 1 ;; esac
if grep -qE '^STRIPE_TEST_WEBHOOK_SECRET=' .env; then
  sed -i.bak -E "s|^STRIPE_TEST_WEBHOOK_SECRET=.*|STRIPE_TEST_WEBHOOK_SECRET=${secret}|" .env && rm -f .env.bak
else
  printf 'STRIPE_TEST_WEBHOOK_SECRET=%s\n' "${secret}" >> .env
fi
echo "webhook secret stored in .env (whsec_…)"
