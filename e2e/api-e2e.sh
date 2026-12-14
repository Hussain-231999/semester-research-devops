#!/usr/bin/env bash
# API-level end-to-end test of the running stack with curl + jq.
# Usage: BASE_URL=http://localhost ./e2e/api-e2e.sh
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost}"
API="$BASE_URL/api"
EMAIL="api-e2e-$(date +%s)-$RANDOM@example.com"
PASSWORD="api-e2e-password"
PASSED=0

pass() { PASSED=$((PASSED + 1)); echo "  ✔ $1"; }
fail() { echo "  ✘ $1"; exit 1; }

# request METHOD PATH [JSON] [TOKEN] -> sets STATUS and BODY
request() {
  local method=$1 path=$2 data=${3:-} token=${4:-}
  local args=(-s -o /tmp/e2e-body -w '%{http_code}' -X "$method" -H 'Content-Type: application/json')
  [[ -n $token ]] && args+=(-H "Authorization: Bearer $token")
  [[ -n $data ]] && args+=(--data "$data")
  STATUS=$(curl "${args[@]}" "$API$path")
  BODY=$(cat /tmp/e2e-body)
}

expect_status() {
  [[ $STATUS == "$1" ]] || fail "$2 (expected HTTP $1, got $STATUS: $BODY)"
  pass "$2"
}

echo "API end-to-end tests against $API"

request GET /health
expect_status 200 "health check"
[[ $(jq -r .database <<<"$BODY") == ok ]] || fail "database is not ok"
[[ $(jq -r .ml_service <<<"$BODY") == ok ]] || fail "ML service is not ok"
pass "database and ML service are reachable from PHP"

request POST /auth/register "{\"name\":\"API E2E\",\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}"
expect_status 201 "register a new user"

request POST /auth/register "{\"name\":\"API E2E\",\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}"
expect_status 409 "duplicate registration is rejected"

request POST /auth/login "{\"email\":\"$EMAIL\",\"password\":\"wrong-password\"}"
expect_status 401 "wrong password is rejected"

request POST /auth/login "{\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}"
expect_status 200 "log in"
TOKEN=$(jq -r .token <<<"$BODY")

request GET /auth/me "" "$TOKEN"
expect_status 200 "token identifies the user"

request GET /catalog/airlines
expect_status 200 "list airlines"
[[ $(jq '.airlines | length' <<<"$BODY") == 14 ]] || fail "expected 14 airlines"
pass "catalog has 14 airlines"

request GET /catalog/airports/JFK
expect_status 200 "airport detail"

FLIGHT='{"MONTH":6,"DAY":15,"DAY_OF_WEEK":1,"AIRLINE":"AA","ORIGIN_AIRPORT":"LAX","DESTINATION_AIRPORT":"JFK","SCHEDULED_TIME":300,"DISTANCE":2475,"SCHEDULED_DEPARTURE_HOUR":8}'

request POST /predictions "$FLIGHT"
expect_status 401 "prediction needs a login"

request POST /predictions '{"MONTH":13,"AIRLINE":"ZZ"}' "$TOKEN"
expect_status 422 "invalid flight is rejected before reaching the model"

request POST /predictions "$FLIGHT" "$TOKEN"
expect_status 201 "submit a flight to the research model"
PROBABILITY=$(jq -r .prediction.delay_probability <<<"$BODY")
PREDICTION_ID=$(jq -r .prediction.id <<<"$BODY")
awk -v p="$PROBABILITY" 'BEGIN { exit !(p >= 0 && p <= 1) }' || fail "probability out of range: $PROBABILITY"
pass "model returned delay probability $PROBABILITY ($(jq -r .prediction.prediction <<<"$BODY"))"

request GET /predictions "" "$TOKEN"
expect_status 200 "list prediction history"
[[ $(jq '.predictions | length' <<<"$BODY") -ge 1 ]] || fail "history is empty"
pass "result was saved to the history"

request GET "/predictions/$PREDICTION_ID" "" "$TOKEN"
expect_status 200 "prediction detail"

echo "All $PASSED API checks passed."
