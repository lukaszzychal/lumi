#!/usr/bin/env bash
# Instalacja WordPressa w lokalnym kontenerze (WP-CLI). Idempotentna: drugi raz tylko odświeża ustawienia.
# Wartości testowe, tylko lokalnie. Użytkownik i hasło admina: zmienne środowiskowe WP_ADMIN_USER / WP_ADMIN_PASSWORD
# (domyślne testowe poniżej). Zmienne można wyeksportować przed uruchomieniem.
set -euo pipefail
cd "$(dirname "$0")/.."
WP_PORT="${WP_PORT:-8080}"
SITE_URL="${SITE_URL:-http://localhost:${WP_PORT}}"
ADMIN_USER="${WP_ADMIN_USER:-lumi_admin}"
ADMIN_PASS="${WP_ADMIN_PASSWORD:-lumi-admin-local-only}"
wp() { docker compose run --rm -T wpcli "$@" < /dev/null; }

echo "Czekam na pliki WordPressa w woluminie..."
for i in $(seq 1 60); do
  if docker compose exec -T wordpress test -f /var/www/html/wp-includes/version.php 2>/dev/null; then break; fi
  sleep 2
done

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="${SITE_URL}" --title="Studio Lumi" \
    --admin_user="${ADMIN_USER}" --admin_password="${ADMIN_PASS}" --admin_email="admin@lumi.example" --skip-email
fi
wp language core install pl_PL --activate || echo "UWAGA: nie udało się pobrać tłumaczenia pl_PL (zostaje angielski)."
wp option update timezone_string "Europe/Warsaw"
wp option update blog_public 0                       # demo: noindex
wp rewrite structure '/porady/%postname%/' --hard
wp post delete 1 2 3 --force 2>/dev/null || true
wp plugin delete hello akismet 2>/dev/null || true
wp option update blogdescription "Salon fryzjerski w Warszawie (demo)"
wp theme activate lumi
wp plugin activate lumi-booking
wp lumi seed
echo "Gotowe: ${SITE_URL}  panel: ${SITE_URL}/wp-admin  (użytkownik: ${ADMIN_USER})"
echo "Maile: http://localhost:${MAIL_UI_PORT:-8025}"
