#!/bin/sh
# Runs both hooks in a container with PHP and git and saves the output.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker build -q -t hooks-example "$dir" > /dev/null
docker run --rm --network none -v "$dir":/app:ro hooks-example \
    sh /app/cases.sh > "$dir/out.txt" 2>&1
cat "$dir/out.txt"
