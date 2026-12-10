#!/usr/bin/env bash
# Adds the A4 settings to the A2 server settings file (only the lines that are missing). Secrets are random and never printed.
# COMPOSE_FILE of A2 gains the A4 overlay, which mounts build/lumi-client into the A2 WordPress.
. "$(dirname "$0")/common.sh"
has() { grep -q "^$1=" "$A2_ENV"; }
umask 077
cp "$A2_ENV" "$A2_ENV.bak-$(date +%F)"
if ! grep -q 'docker-compose.a2.yml' "$A2_ENV"; then
  sed -i "s#^COMPOSE_FILE=\(.*\)#COMPOSE_FILE=\1:$A4_DIR/docker-compose.a2.yml#" "$A2_ENV"
fi
has A4_PLUGIN_DIR || echo "A4_PLUGIN_DIR=$A4_DIR/build/lumi-client" >> "$A2_ENV"
has LUMI_CLIENT_SECRET || echo "LUMI_CLIENT_SECRET=$(openssl rand -hex 32)" >> "$A2_ENV"
has LUMI_CLIENT_DEMO || echo "LUMI_CLIENT_DEMO=1" >> "$A2_ENV"
has LUMI_BOOKING_URL || echo "LUMI_BOOKING_URL=https://lumi-rezerwacje.lukaszzychal.dev/rezerwacja/" >> "$A2_ENV"
has LUMI_VAPID_SUBJECT || echo "LUMI_VAPID_SUBJECT=mailto:salon@lumi.example" >> "$A2_ENV"
if ! has LUMI_VAPID_PUBLIC_KEY; then
  # The key pair comes from the plugin's own library, run in the WP-CLI image; only the settings file sees it.
  a2 run --rm -T -v "$A4_DIR/build/lumi-client:/plugin:ro" --entrypoint php wpcli -r 'require "/plugin/vendor/autoload.php"; $k = Minishlink\WebPush\VAPID::createVapidKeys(); echo "LUMI_VAPID_PUBLIC_KEY={$k["publicKey"]}\nLUMI_VAPID_PRIVATE_KEY={$k["privateKey"]}\n";' < /dev/null >> "$A2_ENV"
fi
chmod 600 "$A2_ENV"
echo "A2 settings updated (backup next to them)"
