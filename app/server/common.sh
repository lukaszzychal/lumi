# Shared by the A4 server scripts. A4 has no database of its own: its plugin lives in the A2 WordPress,
# so WP-CLI runs in the A2 project directory with the A2 settings file (which gains the LUMI_* lines, see make-env.sh).
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
A4_DIR="$(pwd)"
A2_DIR="${A2_DIR:-/srv/apps/lumi-rezerwacje}"
A2_ENV="$A2_DIR/.env"
[ -f "$A2_ENV" ] || { echo "missing A2 settings in $A2_DIR (A2 must be installed first)" >&2; exit 1; }
export COMPOSE_FILE=docker-compose.server.yml # for this directory's own compose calls

a2() { (cd "$A2_DIR" && env -u COMPOSE_FILE docker compose "$@"); }
wp() { a2 run --rm -T wpcli "$@" < /dev/null; }

check_app() {
  local code=""
  for _ in $(seq 1 15); do
    code=$(docker compose exec -T web wget -q -S -O /dev/null "http://127.0.0.1$1" 2>&1 < /dev/null | awk '/HTTP\//{print $2}' | tail -1 || true)
    [ "$code" = 200 ] && return 0
    sleep 2
  done
  echo "$1 returned ${code:-nothing}" >&2
  return 1
}
