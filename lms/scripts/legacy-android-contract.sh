#!/usr/bin/env bash
# Legacy Android content-access contract for test environments only.
#
# Required runtime-only variables:
#   NEX_TEST_EMAIL, NEX_TEST_PASSWORD
# Optional:
#   NEX_TEST_BATCH_ID (defaults to the student's active legacy-login batch)
#
# It never creates users, changes memberships, emits notifications, or prints
# passwords/tokens. The legacy login session is always closed at exit.
# A TLS/certificate failure is a contract failure; do not bypass verification.
set -euo pipefail

base_url="${1:-https://test.nexedu.org}"
base_url="${base_url%/}"
: "${NEX_TEST_EMAIL:?Set NEX_TEST_EMAIL to a disposable test account}"
: "${NEX_TEST_PASSWORD:?Set NEX_TEST_PASSWORD to that account password}"

token="contract-$(python3 -c 'import secrets; print(secrets.token_hex(16))')"
curl_common=(--silent --show-error --max-time 20)
login_body="$(mktemp)"
body="$(mktemp)"
student_id=''
pass=0
fail=0

cleanup() {
  rm -f "$login_body" "$body"
  if [[ -n "$student_id" ]]; then
    curl "${curl_common[@]}" -X POST "$base_url/api/android/home/logout" \
      --data-urlencode "student_id=$student_id" \
      --data-urlencode "token=$token" >/dev/null || true
  fi
}
trap cleanup EXIT

record_pass() { printf 'PASS  %-50s\n' "$1"; pass=$((pass + 1)); }
record_fail() { printf 'FAIL  %-50s %s\n' "$1" "$2" >&2; fail=$((fail + 1)); }

status="$(curl "${curl_common[@]}" -o "$login_body" -w '%{http_code}' -X POST "$base_url/api/android/home/login" \
  --data-urlencode "username=$NEX_TEST_EMAIL" \
  --data-urlencode "password=$NEX_TEST_PASSWORD" \
  --data-urlencode "token=$token" \
  --data-urlencode 'versionCode=999')"

if [[ "$status" != '200' ]]; then
  record_fail 'Legacy Android login' "HTTP $status"
  printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
  exit 1
fi

student_id="$(python3 - "$login_body" <<'PY'
import json, sys
response = json.load(open(sys.argv[1]))
assert str(response.get('status')).lower() == 'true'
student = response.get('studentData') or response.get('data') or {}
value = student.get('studentId') or student.get('student_id') or student.get('id')
assert value
print(value)
PY
)"
active_batch_id="$(python3 - "$login_body" <<'PY'
import json, sys
response = json.load(open(sys.argv[1]))
student = response.get('studentData') or response.get('data') or {}
value = student.get('batchId') or student.get('batch_id')
if value:
    print(value)
PY
)"
batch_id="${NEX_TEST_BATCH_ID:-$active_batch_id}"

if [[ -z "$batch_id" ]]; then
  record_fail 'Legacy Android login' 'no active batch in response'
  printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
  exit 1
fi
record_pass 'Legacy Android login returns studentData and active batch'

for endpoint in get_subject list_book_notes_paper; do
  status="$(curl "${curl_common[@]}" -o "$body" -w '%{http_code}' -X POST "$base_url/api/android/home/$endpoint" \
    --data-urlencode "student_id=$student_id" \
    --data-urlencode "token=$token" \
    --data-urlencode "batch_id=$batch_id" \
    --data-urlencode 'admin_id=1')"
  if [[ "$status" == '200' ]] && python3 - "$body" <<'PY'
import json, sys
response = json.load(open(sys.argv[1]))
assert str(response.get('status')).lower() == 'true'
PY
  then
    record_pass "Legacy Android ${endpoint} authenticated contract"
  else
    record_fail "Legacy Android ${endpoint} authenticated contract" "HTTP $status or response shape"
  fi
done

printf '\nResult: %s passed, %s failed\n' "$pass" "$fail"
[[ "$fail" -eq 0 ]]
