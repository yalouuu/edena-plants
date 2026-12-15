#!/usr/bin/env bash
# Checks that a deployed website answers and stays closed where it must.
# Usage: scripts/smoke-test.sh https://edenaplants.example
set -euo pipefail

url="${1:?Usage: scripts/smoke-test.sh <website address>}"
failures=0

report() { # <label> <expected> <received>
    if [ "$2" = "$3" ]; then
        echo "ok       $1"
    else
        echo "FAILED   $1: expected $2, received $3"
        failures=$((failures + 1))
    fi
}

status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
contains() { grep -qi -- "$1" <<<"$2" && echo yes || echo no; }

home="$(curl -s "$url/")"
headers="$(curl -s -D - -o /dev/null "$url/")"
api="$(curl -s -H 'Accept: application/ld+json' "$url/api/plants")"

report "home page" yes "$(contains '<div id="app">' "$home")"
report "direct access to a page" 200 "$(status "$url/boutique")"
report "API connected to the database" yes "$(contains totalItems "$api")"
report "back office closed to visitors" 401 "$(status "$url/api/admin/orders")"
report "API documentation hidden" 404 "$(status "$url/api/docs")"
report "missing photo" 404 "$(status "$url/uploads/plants/missing.webp")"
report "missing asset" 404 "$(status "$url/assets/missing.js")"
report "secrets not served" no "$(contains APP_SECRET "$(curl -s "$url/.env")")"
report "content security policy" yes "$(contains content-security-policy "$headers")"
report "server version hidden" no "$(contains 'x-powered-by\|^server:' "$(curl -s -D - -o /dev/null "$url/api/plants")")"

[ "$failures" -eq 0 ] && echo "All checks passed." || exit 1
