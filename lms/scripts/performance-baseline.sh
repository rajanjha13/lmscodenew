#!/usr/bin/env bash
# Read-only public performance baseline for the staging LMS.
set -euo pipefail

base_url="${1:-https://test.nexedu.org}"
paths=(
  '/login'
  '/'
  '/api/v1/catalog/courses'
  '/api/v2/catalog/courses'
  '/api/v1/site/settings'
  '/sitemap-courses.xml'
)

printf '%-34s %-6s %s\n' 'Route' 'HTTP' 'Total seconds'
for path in "${paths[@]}"; do
  result="$(curl -ksS -o /dev/null -w '%{http_code} %{time_total}' "$base_url$path")"
  printf '%-34s %-6s %s\n' "$path" ${result}
done
