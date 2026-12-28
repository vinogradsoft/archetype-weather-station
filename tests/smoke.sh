#!/bin/sh
set -eu
cd "$(dirname "$0")/.."

# A fresh project for every run. No access to the developer's station data.
project="weather-smoke-$(date +%s)-$$"
export WEATHER_PORT=0
weather_compose() {
    docker compose -f compose.yaml -p "$project" "$@"
}
cleanup() {
    weather_compose down --timeout 3 --volumes --rmi local
}
trap cleanup EXIT
trap 'exit 1' INT TERM
weather_compose up -d --build --wait --wait-timeout 120
weather_compose exec -T web php tests/smoke.php
