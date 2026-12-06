#!/usr/bin/env bash
# Local only: re-sends a Stripe test event to the running `stripe-listen.sh` (idempotency check). Usage: stripe-resend.sh evt_...
set -euo pipefail
cd "$(dirname "$0")/.."
key="$(grep -E '^STRIPE_TEST_SECRET_KEY=' .env | cut -d= -f2-)"
case "${key}" in sk_test_*|rk_test_*) ;; *) echo "STRIPE_TEST_SECRET_KEY is not a test key" >&2; exit 1 ;; esac
case "${1:-}" in evt_*) ;; *) echo "usage: $0 evt_..." >&2; exit 1 ;; esac
STRIPE_API_KEY="${key}" stripe events resend "$1" >/dev/null && echo "re-sent $1"
