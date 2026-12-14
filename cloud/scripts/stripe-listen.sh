#!/usr/bin/env bash
# Local webhooks: forwards Stripe TEST events to the app and stores the CLI's signing secret in .env.
# Needs the Stripe CLI, logged in by the author (`stripe login`, test mode). Stop with Ctrl+C.
set -euo pipefail
cd "$(dirname "$0")/.."
command -v stripe > /dev/null || { echo "install the Stripe CLI first: https://docs.stripe.com/stripe-cli" >&2; exit 1; }
events=customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,customer.updated,customer.deleted,invoice.payment_succeeded,invoice.payment_action_required
secret=$(stripe listen --print-secret)
case "$secret" in whsec_*) ;; *) echo "the Stripe CLI did not return a webhook secret (run: stripe login)" >&2; exit 1 ;; esac
umask 077
grep -v '^STRIPE_WEBHOOK_SECRET=' .env > .env.new || true
printf 'STRIPE_WEBHOOK_SECRET=%s\n' "$secret" >> .env.new
mv .env.new .env
unset secret
# The containers read .env when they start.
docker compose -p lumi-cloud --profile workers up -d --force-recreate app queue > /dev/null
echo "webhook secret stored in .env; forwarding events to http://localhost:8090/stripe/webhook"
exec stripe listen --events "$events" --forward-to http://localhost:8090/stripe/webhook
