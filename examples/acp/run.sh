#!/bin/sh
# Plays the same prompt four times in Docker and saves the messages in out.txt.
# More options for docker run may follow, for example --name.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker run --rm --network none -v "$dir":/app:ro -w /app "$@" php:8.5-cli-alpine sh -c '
    echo "=== 1. The user allows the edit"
    php editor.php allow php agent.php
    echo "=== 2. The user rejects the edit"
    php editor.php reject php agent.php
    echo "=== 3. The agent does not ask"
    php editor.php allow php agent.php --never-ask
    echo "=== 4. The agent does not ask and runs as a user without write access"
    php editor.php allow su nobody -s /bin/sh -c "php agent.php --never-ask"
' > "$dir/out.txt"
cat "$dir/out.txt"
