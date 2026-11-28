# Shared by the server scripts: project directory, settings, WP-CLI and a request that looks like traffic from Caddy.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
[ -f .env ] || { echo "missing .env (run server/make-env.sh)" >&2; exit 1; }
set -a
. ./.env
set +a
GOLDEN="${DEMO_GOLDEN_DIR:?}"

wp() { docker compose run --rm -T wpcli "$@" < /dev/null; }

check_site() {
  local host="${SITE_URL#https://}" code
  for _ in $(seq 1 15); do
    code=$(docker compose exec -T wordpress curl -s -o /dev/null -w '%{http_code}' -H "Host: $host" -H 'X-Forwarded-Proto: https' "http://localhost$1" < /dev/null || true)
    [ "$code" = 200 ] && return 0
    sleep 2
  done
  echo "$1 returned ${code:-nothing}" >&2
  return 1
}
