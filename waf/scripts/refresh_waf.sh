#!/usr/bin/env bash
#
# Push the hand-edited host file config/rules.conf into the RUNNING waf
# container and hot-reload nginx. No rebuild: this is a fast, runtime-only
# update.
#
# EPHEMERAL: a container recreate/rebuild restores the rule baked into the
# image. The host file stays the source of truth; rebuild the image
# (docker compose --profile hardened up -d --build waf) to persist a change.

set -e

SERVICE="waf"
PROFILE="hardened"
SRC="waf/config/rules.conf"            # host file (relative to repo root)
DST="/etc/nginx/modsec/rules.conf"     # path inside the container

# Run from the repo root (where docker-compose.yml lives), whatever the cwd.
cd "$(dirname "$0")/../.."

echo ">> Copying $SRC into the $SERVICE container..."
docker compose --profile "$PROFILE" exec -T "$SERVICE" sh -c "cat > $DST" < "$SRC"

echo ">> Validating config..."
if ! docker compose --profile "$PROFILE" exec -T "$SERVICE" nginx -t; then
    echo ">> Invalid config (regex typo?). Rule copied but NOT reloaded; nginx keeps the previous rule." >&2
    exit 1
fi

echo ">> Reloading nginx..."
docker compose --profile "$PROFILE" exec -T "$SERVICE" nginx -s reload

# nginx -s reload is asynchronous: give the new workers a moment to take
# over before any probe, otherwise requests still hit the old rule.
sleep 1
echo ">> Done (runtime-only; rebuild to persist)."
