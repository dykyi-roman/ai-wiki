#!/bin/sh
# Runs both scripts in Docker without a network, saves their output next to them.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
run() {
    docker run --rm --network none -v "$dir":/app:ro -w /app php:8.5-cli-alpine php "$1"
}
run llm.php > "$dir/out.txt"
run turns.php > "$dir/turns.txt"
cat "$dir/out.txt" "$dir/turns.txt"
