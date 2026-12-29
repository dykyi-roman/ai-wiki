#!/bin/sh
# Runs the example in Docker and saves its output next to it (out.txt), then
# counts how many of 100 random starts learn the task (starts.txt).
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
in_docker() {
    docker run --rm --network none -v "$dir":/app:ro -w /app \
        php:8.5-cli-alpine "$@"
}
in_docker php backprop.php > "$dir/out.txt"
in_docker sh starts.sh > "$dir/starts.txt"
cat "$dir/out.txt"
echo
tail -n 1 "$dir/starts.txt"
