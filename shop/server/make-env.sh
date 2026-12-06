#!/usr/bin/env bash
# Creates the server's .env (only when missing). Secrets are random and never printed.
# The Stripe TEST keys and the webhook secret are typed in by the author afterwards (docs/DEPLOY.md), never by scripts.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f .env ] && { echo ".env already exists, nothing changed"; exit 0; }
rnd() { openssl rand -hex "${1:-16}"; }
umask 077
tee .env > /dev/null <<ENV
# Portfolio360 demo server (generated $(date +%F)); never commit
COMPOSE_FILE=docker-compose.yml:docker-compose.server.yml
SITE_URL=${SITE_URL:-https://lumi-sklep.lukaszzychal.dev}
DB_NAME=lumi_shop
DB_USER=lumi_shop
DB_PASSWORD=$(rnd)
DB_ROOT_PASSWORD=$(rnd)
WP_ADMIN_USER=lumi-owner
WP_ADMIN_PASSWORD=$(rnd)
MAIL_UI_PORT=${MAIL_UI_PORT:-8026}
DEMO_GOLDEN_DIR=${DEMO_GOLDEN_DIR:-/srv/demo-golden/lumi-sklep}
LUMI_SHOP_INSTANCE=sklep-$(rnd 4)
LUMI_GIFT_CARD_SECRET=$(rnd 32)
# Stripe TEST mode only (sk_test_/pk_test_); the shop switches the gateway off for any other key.
STRIPE_TEST_PUBLISHABLE_KEY=
STRIPE_TEST_SECRET_KEY=
# Signing secret of the webhook endpoint ${SITE_URL:-https://lumi-sklep.lukaszzychal.dev}/?wc-api=wc_stripe (test mode).
STRIPE_TEST_WEBHOOK_SECRET=
ENV
echo ".env created; add the Stripe test keys and the webhook secret with an editor (see docs/DEPLOY.md)"
