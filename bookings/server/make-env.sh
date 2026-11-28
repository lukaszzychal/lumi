#!/usr/bin/env bash
# Creates the server's .env (only when missing). Secrets are random and never printed.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f .env ] && { echo ".env already exists, nothing changed"; exit 0; }
rnd() { openssl rand -hex 16; }
umask 077
tee .env > /dev/null <<ENV
# Portfolio360 demo server (generated $(date +%F)); never commit
COMPOSE_FILE=docker-compose.yml:docker-compose.server.yml
SITE_URL=${SITE_URL:-https://lumi-rezerwacje.lukaszzychal.dev}
DB_NAME=lumi
DB_USER=lumi
DB_PASSWORD=$(rnd)
DB_ROOT_PASSWORD=$(rnd)
WP_ADMIN_USER=lumi-owner
WP_ADMIN_PASSWORD=$(rnd)
MAIL_UI_PORT=${MAIL_UI_PORT:-8025}
DEMO_GOLDEN_DIR=${DEMO_GOLDEN_DIR:-/srv/demo-golden/lumi-rezerwacje}
ENV
echo ".env created"
