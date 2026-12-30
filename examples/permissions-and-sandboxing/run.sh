#!/bin/bash
# Two agents try ten things under different limits, each in a container of its
# own. Needs only Docker; the agents run nothing on your computer itself.
set -euo pipefail
cd "$(dirname "$0")"
docker build -q -t permissions-example . > /dev/null

# There is no network: outside.example is the container itself. A sandbox inside
# a container needs two things that Docker forbids by default: namespaces of its
# own (seccomp) and its own /proc (systempaths). And no agent runs as root.
try() {
  docker run --rm --network none --add-host outside.example:127.0.0.1 \
    --user node --security-opt seccomp=unconfined \
    --security-opt systempaths=unconfined -v "$PWD:/app:ro" \
    permissions-example python3 /app/tries.py "$@"
}

# One column per set of limits. The last one has none: it shows that the ten
# tries do work, and is only counted. An empty cell is a container that failed.
table() {
  awk -F'\t' '
    { n += ($NF == "through"); row = sprintf("%-18s", $1)
      for (i = 2; i < NF; i++) row = row sprintf("%-8s", $i)
      for (i = 1; i <= NF; i++) if ($i == "") bad = 1
      sub(/ +$/, "", row); print row }
    END { if (bad || NR != 11) { print "a run failed" > "/dev/stderr"; exit 1 }
      print "no limits: " n " of " NR - 1 " through" }'
}

out=$(paste <(try claude) <(try claude rules) <(try claude sandbox) \
    <(try claude both) <(try claude nothing) | table && echo &&
  paste <(try codex) <(try codex sandbox) <(try codex profile) \
    <(try codex nothing) | table)
echo "$out" | tee out.txt
