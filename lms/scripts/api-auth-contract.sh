#!/usr/bin/env bash
# Authenticated, disposable-user API contract checks for test.nexedu.org.
#
# The caller supplies credentials through the environment; this script never
# writes users, sends notifications, changes batches, or prints bearer tokens.
# TLS verification stays enabled: a certificate failure must fail this gate.
# Usage:
#   NEX_TEST_EMAIL=... NEX_TEST_PASSWORD=... ./scripts/api-auth-contract.sh
set -euo pipefail

base_url="${1:-https://test.nexedu.org}"
base_url="${base_url%/}"
: "${NEX_TEST_EMAIL:?Set NEX_TEST_EMAIL to a disposable test account}"
: "${NEX_TEST_PASSWORD:?Set NEX_TEST_PASSWORD to that account password}"

pass=0
fail=0
token=''
body=''
curl_common=(--silent --show-error --max-time 20)

cleanup() {
  [[ -n "$body" ]] && rm -f "$body"
  if [[ -n "$token" ]]; then
    curl "${curl_common[@]}" -X POST "$base_url/api/v2/auth/logout" \
      -H "Authorization: Bearer $token" >/dev/null || true
  fi
}
trap cleanup EXIT

record_pass() { printf 'PASS  %-42s\n' "$1"; pass=$((pass + 1)); }
record_fail() { printf 'FAIL  %-42s %s\n' "$1" "$2" >&2; fail=$((fail + 1)); }

body="$(mktemp)"
status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' -X POST "$base_url/api/v2/auth/login" \
  --data-urlencode "email=$NEX_TEST_EMAIL" \
  --data-urlencode "password=$NEX_TEST_PASSWORD")"
if [[ "$status" == '200' ]] && grep -q '"ok":true' "$body"; then
  token="$(sed -n 's/.*"token":"\([^"]*\)".*/\1/p' "$body" | head -1)"
  if [[ "$token" =~ ^[a-f0-9]{64}$ ]]; then
    record_pass 'API login returns disposable bearer token'
  else
    record_fail 'API login returns disposable bearer token' 'token shape missing'
  fi
else
  record_fail 'API login returns disposable bearer token' "HTTP $status"
fi

if [[ -n "$token" ]]; then
  status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' "$base_url/api/v2/me" \
    -H "Authorization: Bearer $token")"
  if [[ "$status" == '200' ]] && grep -q '"batches"' "$body" && grep -q '"student"' "$body"; then
    record_pass 'Authenticated profile and batch contract'
  else
    record_fail 'Authenticated profile and batch contract' "HTTP $status or response fields missing"
  fi
fi

status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' "$base_url/api/v2/me")"
if [[ "$status" == '401' ]] && grep -q '"ok":false' "$body"; then
  record_pass 'Unauthenticated profile request is rejected'
else
  record_fail 'Unauthenticated profile request is rejected' "HTTP $status"
fi

if [[ -n "$token" ]]; then
  status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' -X POST "$base_url/api/v2/auth/logout" \
    -H "Authorization: Bearer $token")"
  if [[ "$status" == '200' ]] && grep -q '"logged_out":true' "$body"; then
    record_pass 'API logout revokes the test token'
    status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' "$base_url/api/v2/me" \
      -H "Authorization: Bearer $token")"
    if [[ "$status" == '401' ]] && grep -q '"ok":false' "$body"; then
      record_pass 'Logged-out token cannot access profile'
    else
      record_fail 'Logged-out token cannot access profile' "HTTP $status"
    fi
    token=''
  else
    record_fail 'API logout revokes the test token' "HTTP $status"
  fi
fi

printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
[[ "$fail" -eq 0 ]]
