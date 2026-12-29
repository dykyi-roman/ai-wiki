#!/bin/sh
# Installs the packages, then runs the server and the requests in one container
# without a network. The key pair is made there at run time and vanishes with it.
set -eu
cd "$(dirname "$0")"

docker run --rm -v "$PWD":/app -w /app composer:2 \
    composer install --no-interaction --quiet

docker run --rm --network none -v "$PWD":/app:ro -w /app php:8.5-cli-alpine \
    php requests.php > out.txt

cat out.txt
