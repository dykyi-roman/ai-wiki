#!/bin/sh
# Runs the lint in Docker and saves its output next to it.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker run --rm --network none -v "$dir":/app:ro -w /app php:8.5-cli-alpine \
    sh -c 'php lint.php; echo "exit code $?"' > "$dir/out.txt"
cat "$dir/out.txt"
