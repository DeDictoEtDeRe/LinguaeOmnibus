#!/usr/bin/env bash

set -Eeuo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="${PROJECT_ROOT}/deploy/container/compose.yaml"
HEALTH_URL="${LINGUAEOMNIBUS_HEALTH_URL:-http://127.0.0.1:8080/api/v1/health}"

if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
    COMPOSE=(docker compose)
elif command -v docker-compose >/dev/null 2>&1; then
    COMPOSE=(docker-compose)
else
    echo "Docker with Docker Compose is required." >&2
    echo "Install Docker Engine and the Compose plugin, then run this script again." >&2
    exit 1
fi

if ! command -v curl >/dev/null 2>&1; then
    echo "curl is required to verify that the server is ready." >&2
    exit 1
fi

echo "Starting LinguaeOmnibus with lighttpd and PHP-FPM..."
"${COMPOSE[@]}" -f "${COMPOSE_FILE}" up --build --detach

for ((attempt = 1; attempt <= 60; attempt++)); do
    if curl --fail --silent --show-error "${HEALTH_URL}" >/dev/null 2>&1; then
        echo "LinguaeOmnibus is ready at http://127.0.0.1:8080/"
        exit 0
    fi
    sleep 2
done

echo "The server did not become ready within 120 seconds." >&2
echo "Inspect the containers with:" >&2
echo "  ${COMPOSE[*]} -f \"${COMPOSE_FILE}\" logs" >&2
exit 1
