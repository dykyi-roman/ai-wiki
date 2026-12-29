#!/bin/sh
# Runs the example in Docker and saves both outputs next to it: the request
# shown on the page, then the attempts to get past the two checks.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
php() {
    docker run --rm --network none -v "$dir":/app:ro -w /app \
        php:8.5-cli-alpine php "$1"
}
php refund.php > "$dir/out.txt"
php attacks.php > "$dir/attacks.txt"
cat "$dir/out.txt" "$dir/attacks.txt"
