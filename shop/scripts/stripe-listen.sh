#!/usr/bin/env bash
# Local only: forwards Stripe test events to the local shop, using the shop's test key from .env (no `stripe login` needed).
set -euo pipefail
cd "$(dirname "$0")/.."
key="$(grep -E '^STRIPE_TEST_SECRET_KEY=' .env | cut -d= -f2-)"
case "${key}" in sk_test_*|rk_test_*) ;; *) echo "STRIPE_TEST_SECRET_KEY is not a test key" >&2; exit 1 ;; esac
port="$(grep -E '^WP_PORT=' .env | cut -d= -f2- || true)"
# Only the events the WooCommerce Stripe gateway handles (newer CLI versions require an explicit list).
events="payment_intent.succeeded,payment_intent.payment_failed,payment_intent.processing,payment_intent.requires_action,payment_intent.amount_capturable_updated,charge.succeeded,charge.failed,charge.captured,charge.refunded,charge.refund.updated,charge.dispute.created,charge.dispute.closed,review.opened,review.closed"
STRIPE_API_KEY="${key}" exec stripe listen --events "${events}" --forward-to "localhost:${port:-8081}/?wc-api=wc_stripe"
