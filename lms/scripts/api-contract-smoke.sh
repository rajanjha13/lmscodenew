#!/usr/bin/env bash
# Read-only contract checks for the staged Nex Edu LMS.
# These protect the existing mobile/web API surface during modernization.
set -euo pipefail

base_url="${1:-https://test.nexedu.org}"
pass=0
fail=0

check_json() {
  local name="$1" method="$2" path="$3"
  local body status content_type
  body="$(mktemp)"
  if [ "$method" = 'POST' ]; then
    status="$(curl -ksS -o "$body" -w '%{http_code}' -X POST "$base_url$path")"
  else
    status="$(curl -ksS -o "$body" -w '%{http_code}' "$base_url$path")"
  fi
  content_type="$(file -b --mime-type "$body")"
  if [ "$content_type" = 'application/json' ] && [ "$status" -ge 200 ] && [ "$status" -lt 500 ]; then
    printf 'PASS  %-36s %s JSON\n' "$name" "$status"; pass=$((pass + 1))
  else
    printf 'FAIL  %-36s %s %s\n' "$name" "$status" "$content_type"; fail=$((fail + 1))
  fi
  rm -f "$body"
}

check_status() {
  local name="$1" method="$2" path="$3" expected="$4" status
  if [ "$method" = 'POST' ]; then
    status="$(curl -ksS -o /dev/null -w '%{http_code}' -X POST "$base_url$path")"
  else
    status="$(curl -ksS -o /dev/null -w '%{http_code}' "$base_url$path")"
  fi
  if [ "$status" = "$expected" ]; then
    printf 'PASS  %-36s %s expected\n' "$name" "$status"; pass=$((pass + 1))
  else
    printf 'FAIL  %-36s %s expected %s\n' "$name" "$status" "$expected"; fail=$((fail + 1))
  fi
}

check_json 'Legacy public course catalogue' GET  '/api/v1/catalog/courses'
check_json 'Modern public course catalogue' GET  '/api/v2/catalog/courses'
check_json 'Legacy site settings'            GET  '/api/v1/site/settings'
check_json 'Modern login validation contract' POST '/api/v2/auth/login'
check_status 'Legacy live-class request protection' POST '/Home/checkActiveLiveClass' 403

printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
[ "$fail" -eq 0 ]
