#!/usr/bin/env bash
# HTTP smoke test for a running oziScript app.
# Usage: bash tests/smoke.sh [port]
set -euo pipefail

cd "$(dirname "$0")/.."

PORT="${1:-3999}"
PHP="${PHP:-php}"
LOG="${TMPDIR:-/tmp}/ozi-smoke-$$.log"

"$PHP" ozi serve "$PORT" > "$LOG" 2>&1 &
PID=$!

cleanup() {
  kill "$PID" 2>/dev/null || true
  rm -f "$LOG"
}
trap cleanup EXIT

for _ in $(seq 1 30); do
  if curl -sf "http://localhost:$PORT/api/ping" >/dev/null 2>&1; then
    break
  fi
  sleep 0.2
done

HOME_BODY=$(curl -sf "http://localhost:$PORT/")
UPDATES_BODY=$(curl -sf "http://localhost:$PORT/updates")
DOCS_BODY=$(curl -sf "http://localhost:$PORT/docs")
COMPONENTS_BODY=$(curl -sf "http://localhost:$PORT/components")
PING_BODY=$(curl -sf "http://localhost:$PORT/api/ping")

[[ "$HOME_BODY" == *'Learn once, build anywhere.'* ]]
[[ "$HOME_BODY" == *'data-ozi-code-tabs'* ]]
[[ "$HOME_BODY" == *'data-ozi-code-tab="1"'* ]]
[[ "$UPDATES_BODY" == *"What's new in oziScript"* ]]
[[ "$DOCS_BODY" == *'Learn oziScript'* ]]
[[ "$DOCS_BODY" == *'id="installation"'* ]]
[[ "$DOCS_BODY" == *'Installation guide'* ]]
[[ "$DOCS_BODY" == *'composer create-project ozi/ozi_script projectName'* ]]
[[ "$DOCS_BODY" == *'href="/docs#requirements"'* ]]
[[ "$COMPONENTS_BODY" == *'Components &amp; widgets'* || "$COMPONENTS_BODY" == *'Components & widgets'* ]]
[[ "$PING_BODY" == *'"status":"ok"'* ]]

echo "route smoke OK"
