#!/usr/bin/env bash
# Lighthouse mobile for four screens of the built app (make preview must run on :3005).
# Runs in an arm64 Linux container: the local Node is x64 and Lighthouse refuses Chrome under Rosetta.
# socat makes the app reachable as http://localhost:3005 inside the container, so the
# HTTPS-only checks (COOP, secure context) behave as they do for a real localhost origin.
set -euo pipefail
cd "$(dirname "$0")/.."
OUT="$PWD/docs/audit/lighthouse"
mkdir -p "$OUT"
API=http://localhost:3005/wp-json/lumi-client/v1

demo_cookie() {
  curl -s -D - -o /dev/null -X POST -H 'X-Lumi-Client: 1' -H 'Content-Type: application/json' \
    -d "{\"role\":\"$1\"}" "$API/auth/demo" | sed -n 's/.*lumi_client=\([0-9a-f]*\).*/\1/p'
}

CLIENT=$(demo_cookie client)
OWNER=$(demo_cookie owner)

docker run --rm --add-host=host.docker.internal:host-gateway -v "$OUT":/out \
  -e CLIENT="$CLIENT" -e OWNER="$OWNER" node:24-bookworm-slim bash -c '
  set -e
  apt-get update -qq >/dev/null && apt-get install -y -qq chromium socat >/dev/null 2>&1
  npm i -g lighthouse@12 --silent >/dev/null 2>&1
  socat TCP-LISTEN:3005,fork,reuseaddr TCP:host.docker.internal:3005 &
  sleep 1
  run() { # name path cookie
    local headers=()
    [ -n "$3" ] && headers=(--extra-headers="{\"Cookie\":\"lumi_client=$3\"}")
    CHROME_PATH=/usr/bin/chromium lighthouse "http://localhost:3005$2" --form-factor=mobile \
      --screenEmulation.mobile --chrome-flags="--headless=new --no-sandbox" "${headers[@]}" \
      --output=json --output-path="/out/$1.json" --quiet
  }
  run logowanie /logowanie ""
  run start / "$CLIENT"
  run punkty /punkty "$CLIENT"
  run statystyki /statystyki "$OWNER"
'

for f in "$OUT"/*.json; do
  node -e "const r=require('$f');console.log(require('path').basename('$f','.json').padEnd(11),r.finalDisplayedUrl.padEnd(34),Object.values(r.categories).map(c=>c.id+' '+Math.round(c.score*100)).join('  '))"
done
