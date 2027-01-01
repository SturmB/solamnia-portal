#!/usr/bin/env bash
# Deploys the latest portal image on Solamnia. Stops first if .env is missing a
# setting that .env.production.example on main lists. Lives beside compose.yaml.
set -euo pipefail
cd "$(dirname "$0")"

template=$(curl -fsS https://raw.githubusercontent.com/SturmB/solamnia-portal/main/.env.production.example)

missing=""
while read -r key; do
    grep -q "^$key=" .env || missing+="  $key"$'\n'
done < <(grep -oE '^[A-Z][A-Z0-9_]*' <<<"$template")

if [[ -n $missing ]]; then
    printf 'Not deployed. Add these to .env first:\n%s' "$missing"
    exit 1
fi

docker compose pull
docker compose up -d
