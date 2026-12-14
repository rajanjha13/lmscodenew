#!/usr/bin/env bash
set -euo pipefail

# Read-only staging contract checks. A paid-order/device test remains separate.
base="${1:-https://test.nexedu.org}"
base="${base%/}"
tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT

status="$(curl --fail-with-body --silent --show-error --output "$tmp" --write-out '%{http_code}' "$base/api/v1/soft-copies")"
test "$status" = 200
python3 -c 'import json, pathlib, sys; raw=pathlib.Path(sys.argv[1]).read_text(); assert isinstance(json.loads(raw), dict) and "external_url" not in raw and "storage_path" not in raw' "$tmp"
echo 'PASS  Public PDF catalogue returns JSON without source URLs'

status="$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "$base/api/v1/soft-copies/mine")"
test "$status" = 401
echo 'PASS  Anonymous purchase library denied'

status="$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "$base/api/v1/soft-copies/download/0")"
test "$status" = 404
echo 'PASS  Missing entitlement cannot download'
