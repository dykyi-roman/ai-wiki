#!/bin/sh
# Installs the SDK in Docker, starts the server, sends requests.jsonl, saves the exchange.
set -eu
cd "$(dirname "$0")"

docker run --rm -v "$PWD":/app -w /app composer:2 \
    composer require --no-interaction --quiet mcp/sdk:0.10.0

docker run --rm --network none -v "$PWD":/app -w /app php:8.5-cli-alpine \
    php client.php > out.txt

cat out.txt
