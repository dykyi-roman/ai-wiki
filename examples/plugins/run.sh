#!/bin/sh
# Builds an image with both agents, runs the cases side by side, each in its
# own container without a network, and saves their output.
set -eu
cd "$(dirname "$0")"
docker build -q -t plugins-example . > /dev/null
parts=$(mktemp -d)
cases='install places update repository image broken inspect codex'
for case in $cases; do
    docker run --rm --network none -v "$PWD":/example:ro plugins-example \
        sh /example/cases.sh "$case" > "$parts/$case" 2>&1 &
done
wait
for case in $cases; do cat "$parts/$case"; done > out.txt
cat out.txt
