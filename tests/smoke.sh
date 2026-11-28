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

curl -sf "http://localhost:$PORT/" >/dev/null
curl -sf "http://localhost:$PORT/api/ping" | grep -q '"status":"ok"'

echo "route smoke OK"
