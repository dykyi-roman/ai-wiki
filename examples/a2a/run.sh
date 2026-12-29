#!/bin/sh
# Starts server.php in a container without internet, plays both clients against
# it and saves what they print. Only building the image of the SDK needs a network.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
name="${NAME:-a2a-example}"

docker build --quiet --tag "$name-sdk" - < "$dir/Dockerfile" > /dev/null
trap 'docker rm --force "$name" > /dev/null' EXIT
docker run --detach --name "$name" --network none \
    --add-host agent.shipping.example:127.0.0.1 \
    --volume "$dir":/app:ro --workdir /app php:8.5-cli-alpine \
    php -S 127.0.0.1:80 server.php > /dev/null
sleep 1

docker run --rm --network "container:$name" --volume "$dir":/app:ro \
    --workdir /app php:8.5-cli-alpine php client.php > "$dir/out.txt"
docker run --rm --network "container:$name" --volume "$dir":/app:ro \
    --workdir /app "$name-sdk" python check.py > "$dir/check.txt"
cat "$dir/out.txt" "$dir/check.txt"
