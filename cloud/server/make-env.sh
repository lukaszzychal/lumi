#!/usr/bin/env bash
# Creates the server's .env (only when missing). Secrets are random and never printed.
# The Stripe TEST keys and price ids are typed in by the author afterwards (docs/DEPLOY.md), never by scripts.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f .env ] && { echo ".env already exists, nothing changed"; exit 0; }
rnd() { openssl rand -hex "${1:-16}"; }
umask 077
tee .env > /dev/null <<ENV
# Portfolio360 demo server (generated $(date +%F)); never commit
COMPOSE_FILE=docker-compose.server.yml
APP_NAME="Lumi Cloud"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=${APP_URL:-https://lumi-cloud.lukaszzychal.dev}
APP_TIMEZONE=Europe/Warsaw
APP_LOCALE=pl
APP_FALLBACK_LOCALE=pl
APP_FAKER_LOCALE=pl_PL
LUMI_DEMO=true
# Private platform admin (full Filament access); the public demo admin is read-only.
LUMI_ADMIN_EMAIL=admin@lumi-cloud.test
LUMI_ADMIN_PASSWORD=$(rnd 16)
BCRYPT_ROUNDS=12
DB_CONNECTION=pgsql
DB_DATABASE=lumi_cloud
DB_USERNAME=lumi_cloud
DB_PASSWORD=$(rnd)
REDIS_CLIENT=phpredis
REDIS_PASSWORD=$(rnd)
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
QUEUE_CONNECTION=redis
CACHE_STORE=redis
MAIL_FROM_ADDRESS="powiadomienia@lumi-cloud.test"
MAIL_FROM_NAME="Lumi Cloud"
MAIL_UI_PORT=${MAIL_UI_PORT:-8028}
SMS_GATEWAY=sandbox
# Stripe TEST mode only (sk_test_/pk_test_); the app refuses any other key and the webhook answers 403.
STRIPE_KEY=
STRIPE_SECRET=
# Signing secret of the endpoint \${APP_URL}/stripe/webhook (server/stripe-webhook.sh writes it).
STRIPE_WEBHOOK_SECRET=
STRIPE_PRICE_START=
STRIPE_PRICE_SALON=
STRIPE_PRICE_SIEC=
CASHIER_CURRENCY=pln
CASHIER_CURRENCY_LOCALE=pl_PL
ENV
echo ".env created; add the Stripe test keys and price ids with an editor (see docs/DEPLOY.md)"
