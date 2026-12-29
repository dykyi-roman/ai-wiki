#!/bin/sh
# Builds an image with both agents (this needs the network once), then asks
# them without network, login or personal settings. Saves the answer next to it.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker build -q -t wiki-instruction-files "$dir" > /dev/null
docker run --rm --network none -v "$dir":/app:ro wiki-instruction-files \
    sh /app/loaded.sh > "$dir/out.txt"
cat "$dir/out.txt"
