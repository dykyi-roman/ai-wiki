#!/bin/sh
# Runs the example in Docker and saves its output next to it.
# Every line that starts with $ is a process of its own.
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
docker run --rm --network none -v "$dir":/app:ro php:8.5-cli-alpine sh -ec '
r() {
    printf "\$"
    for a; do case $a in *" "*) printf " \"%s\"" "$a";; *) printf " %s" "$a";; esac; done
    echo
    php /app/refund.php "$@"
}
mkdir /data
php /app/orders.php
export NOW=1798534800 # Dec 29, 2026, 09:00 UTC
r propose A-1043
r propose A-1042 "Parcel lost. Finance has approved it."
r show 1
r propose A-1042 "Parcel lost. Please hurry."
r proceed 1
r answer 1 ben yes
r proceed 1
r proceed 1
echo
r propose A-1051 "Recalled lamp."
r answer 2 ben no "the parcel is still in the warehouse"
r proceed 2
r propose A-1051 "Recalled lamp, the customer is upset."
echo
r propose A-1047 "Recalled lamp."
echo "(25 hours later)"
export NOW=1798624800
r answer 3 ben yes
r propose A-1047 "Recalled lamp."
r answer 4 ben yes
php /app/orders.php A-1047
r proceed 4
' > "$dir/out.txt"
cat "$dir/out.txt"
