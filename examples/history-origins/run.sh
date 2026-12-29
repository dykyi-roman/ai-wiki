#!/bin/sh
# Runs the example in Docker and saves its output next to it.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker run --rm --network none -v "$dir":/app:ro -w /app php:8.5-cli-alpine \
    php perceptron.php > "$dir/out.txt"
cat "$dir/out.txt"
