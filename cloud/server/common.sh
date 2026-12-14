# Shared by the server scripts: project directory, settings and a request that looks like traffic from Caddy.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
[ -f .env ] || { echo "missing .env (run server/make-env.sh)" >&2; exit 1; }
set -a
. ./.env
set +a

artisan() { docker compose exec -T app php artisan "$@" < /dev/null; }

check_site() {
  local host="${APP_URL#https://}" code
  for _ in $(seq 1 15); do
    code=$(docker compose exec -T app curl -s -o /dev/null -w '%{http_code}' -H "Host: $host" -H 'X-Forwarded-Proto: https' "http://localhost:8080$1" < /dev/null || true)
    [ "$code" = 200 ] && return 0
    sleep 2
  done
  echo "$1 returned ${code:-nothing}" >&2
  return 1
}
