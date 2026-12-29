#!/bin/sh
# Runs inside the container: the four answers after each of the starts 1 to 100.
# A start is stuck when an answer stays on the wrong side of 0.5.
for start in $(seq 1 100); do
    php backprop.php "$start" | awk -v start="$start" '
        /^ / { right += ($3 > 0.5) == ($1 != $2); answers = answers "  " $3 }
        END { print "start " start ":" answers (right == 4 ? "" : "  stuck") }'
done | awk '{ print } !/stuck/ { good++ }
    END { print good " of " NR " starts end with four right answers" }'
