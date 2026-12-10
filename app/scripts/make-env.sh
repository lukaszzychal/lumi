#!/usr/bin/env bash
# Writes the local settings file for development: random secret and a fresh VAPID key pair. Never committed (.gitignore).
# Usage: scripts/make-env.sh [path]   (default: app/.env; an existing file is kept)
set -euo pipefail
cd "$(dirname "$0")/.."
target="${1:-.env}"
[ -f "$target" ] && { echo "$target exists, kept"; exit 0; }
[ -f plugins/lumi-client/vendor/autoload.php ] || (cd plugins/lumi-client && composer install -q --no-interaction)
keys=$(php -r 'require "plugins/lumi-client/vendor/autoload.php"; $k = Minishlink\WebPush\VAPID::createVapidKeys(); echo "LUMI_VAPID_PUBLIC_KEY={$k["publicKey"]}\nLUMI_VAPID_PRIVATE_KEY={$k["privateKey"]}\n";')
umask 077
{
  echo "# Local A4 settings (generated $(date +%F)). Test values only."
  echo "LUMI_CLIENT_SECRET=$(openssl rand -hex 32)"
  echo "LUMI_CLIENT_DEMO=1"
  echo "$keys"
  echo "LUMI_VAPID_SUBJECT=mailto:salon@lumi.example"
  echo "LUMI_BOOKING_URL=http://localhost:8082/rezerwacja/"
} > "$target"
echo "written: $target"
