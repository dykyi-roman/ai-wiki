#!/bin/sh
# Runs both agents in a container without a network and saves the output.
# A sandbox inside Docker needs the two security options and a user who is not
# root. Without them each command in the sandbox fails, and that looks safe.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker build -q -t subagents-example - < "$dir/Dockerfile" > /dev/null
docker run --rm --network none --user node \
    --security-opt seccomp=unconfined --security-opt systempaths=unconfined \
    -v "$dir":/example:ro subagents-example python3 /example/cases.py \
    > "$dir/out.txt"
cat "$dir/out.txt"
