#!/bin/sh
# Checks agent.php and out.txt and saves the results in checks.txt:
#   sh check.sh schema.json
# schema.json is the schema of version 1, the file schema/v1/schema.json in
# github.com/agentclientprotocol/agent-client-protocol. More options for
# docker run may follow it. Only the build of the two images needs the network.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
schema="$(cd "$(dirname "$1")" && pwd)/$(basename "$1")"
shift
docker build -q -t acp-example-sdk -f "$dir/Dockerfile.sdk" "$dir" > /dev/null
docker build -q -t acp-example-tck -f "$dir/Dockerfile.tck" "$dir" > /dev/null
{
    echo "=== JSON schema of version 1 and the official Python SDK 1.2.0"
    docker run --rm --network none -v "$dir":/app:ro -v "$schema":/schema.json:ro \
        "$@" acp-example-sdk python3 /app/check.py /schema.json /app/out.txt
    echo
    echo "=== Test kit of the ACP project, v0.6.0, without the skipped lines"
    docker run --rm --network none -v "$dir":/app:ro "$@" acp-example-tck sh -c '
        mkdir -p /tmp/shop
        acp-tck --agent-cwd /tmp/shop --timeout 3 --startup-timeout 3 \
            --test-timeout 8 -- php /app/agent.php' \
        | sed -n '/requirement summary/,$p' | grep -v SKIP
} > "$dir/checks.txt"
cat "$dir/checks.txt"
