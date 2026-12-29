#!/bin/sh
# Plays the crash twice, without and with a key. A container per case, so each
# case has its own files. Step 4 is the refund: the first process dies in it.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
php() {
    docker run --rm --network none -v "$dir":/app:ro \
        php:8.5-cli-alpine sh -c "$1"
}

for mode in no-key key; do
    php "exec 2>&1
        echo '== $mode, process 1'; php /app/agent.php run-7 $mode 4
        echo '== $mode, process 2'; php /app/agent.php run-7 $mode
        echo \"refunds paid: \$(wc -l < /tmp/refunds.log)\""
done > "$dir/out.txt"

# What the first process leaves behind.
php 'php /app/agent.php run-7 no-key 4 > /dev/null 2>&1
    cat /tmp/run-7.log' > "$dir/log.txt"

cat "$dir/out.txt" "$dir/log.txt"
