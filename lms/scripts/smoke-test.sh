#!/usr/bin/env bash
# Nex Edu read-only release smoke test.
#
# Usage:
#   ./scripts/smoke-test.sh https://test.nexedu.org
#
# This intentionally performs GET checks only. It must not create users,
# trigger notifications, write to the database, or invoke payment callbacks.

set -euo pipefail

BASE_URL="${1:-https://test.nexedu.org}"
BASE_URL="${BASE_URL%/}"
pass=0
fail=0

check_status() {
  local name="$1" path="$2" expected="$3" status
  if ! status="$(curl --silent --show-error --location --output /dev/null --write-out '%{http_code}' --max-time 20 "$BASE_URL$path")"; then
    status='000'
  fi
  if [[ "$status" == "$expected" ]]; then
    printf 'PASS  %-34s %s\n' "$name" "$status"
    pass=$((pass + 1))
  else
    printf 'FAIL  %-34s expected %s, received %s\n' "$name" "$expected" "$status" >&2
    fail=$((fail + 1))
  fi
}

check_json() {
  local name="$1" path="$2" body content_type status metadata
  body="$(mktemp)"
  if ! metadata="$(curl --silent --show-error --location --output "$body" --write-out '%{http_code} %{content_type}' --max-time 20 "$BASE_URL$path")"; then
    metadata='000 unknown'
  fi
  status="${metadata%% *}"
  content_type="${metadata#* }"
  if [[ "$status" == '200' ]] && [[ "$content_type" == application/json* ]] && python3 -m json.tool "$body" >/dev/null 2>&1; then
    printf 'PASS  %-34s HTTP 200 JSON response\n' "$name"
    pass=$((pass + 1))
  else
    printf 'FAIL  %-34s expected HTTP 200 JSON, received %s %s\n' "$name" "$status" "$content_type" >&2
    fail=$((fail + 1))
  fi
  rm -f "$body"
}

check_content_type() {
  local name="$1" path="$2" expected_type="$3" body content_type status metadata
  body="$(mktemp)"
  if ! metadata="$(curl --silent --show-error --location --output "$body" --write-out '%{http_code} %{content_type}' --max-time 20 "$BASE_URL$path")"; then
    metadata='000 unknown'
  fi
  status="${metadata%% *}"
  content_type="${metadata#* }"
  if [[ "$status" == '200' ]] && [[ "$content_type" == "$expected_type"* ]] && [[ -s "$body" ]]; then
    printf 'PASS  %-34s %s\n' "$name" "$expected_type"
    pass=$((pass + 1))
  else
    printf 'FAIL  %-34s expected non-empty %s response\n' "$name" "$expected_type" >&2
    fail=$((fail + 1))
  fi
  rm -f "$body"
}

check_pattern() {
  local name="$1" path="$2" pattern="$3" body status
  body="$(mktemp)"
  if status="$(curl --silent --show-error --location --output "$body" --write-out '%{http_code}' --max-time 20 "$BASE_URL$path")" \
      && [[ "$status" == '200' ]] && grep -Eq "$pattern" "$body"; then
    printf 'PASS  %-34s contract present\n' "$name"
    pass=$((pass + 1))
  else
    printf 'FAIL  %-34s expected response contract missing\n' "$name" >&2
    fail=$((fail + 1))
  fi
  rm -f "$body"
}

printf 'Nex Edu smoke test: %s\n\n' "$BASE_URL"
check_status 'Login page' '/login' '200'
check_pattern 'Service readiness' '/health' '"status":"ok"'
check_status 'Course sitemap' '/sitemap-courses.xml' '200'
check_status 'Robots policy' '/robots.txt' '200'
check_json 'V2 course catalogue' '/api/v2/catalog/courses'
check_json 'V1 course catalogue' '/api/v1/catalog/courses'
check_json 'Library catalogue API' '/api/v1/library/courses'
check_json 'Blog catalogue API' '/api/v1/blog/posts'
check_json 'Course catalogue feed' '/courses-feed.json'
check_content_type 'Meta product feed' '/api/v1/marketing/product-feed.xml' 'application/xml'
check_pattern 'Storefront mode contract' '/api/v1/site/settings' '"mode":"(standard|commerce)"'
printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
[[ "$fail" -eq 0 ]]
