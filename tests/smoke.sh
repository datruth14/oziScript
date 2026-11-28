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
PING_BODY=$(curl -sf "http://localhost:$PORT/api/ping")

[[ "$HOME_BODY" == *'Fresh from the GitHub-connected build'* ]]
[[ "$UPDATES_BODY" == *"What's new in oziScript"* ]]
[[ "$PING_BODY" == *'"status":"ok"'* ]]

echo "route smoke OK"
