#!/bin/sh
# Builds nine layouts of one repository and asks both agents what they have
# loaded. No model is called: Claude Code answers /context itself, Codex
# prints the input it would send.
set -eu

claude_code() {
    claude -p '/context all' < /dev/null \
        | sed -n "s#^| Project | $repo/\([^ ]*\) .*#\1#p"
}

codex_cli() {
    mkdir "$repo.codex" # a home of its own, because all layouts run at once
    CODEX_HOME="$repo.codex" codex debug prompt-input > "$repo.json"
    # This input names no files, so a file counts as loaded when its first
    # line is in there. A file that was cut further down counts as well.
    (cd "$repo" && find . -name '*.md' | sort | cut -c 3-) |
        while read -r file; do
            if grep -qF "$(head -n 1 "$repo/$file")" "$repo.json"; then
                echo "$file"
            fi
        done
}

on_one_line() { paste -s -d , - | sed 's/,/, /g'; }

layout() { # number, start folder, what lies in the repository
    repo="/layouts/$1"
    cp -R /layouts/shop "$repo"
    git init -q "$repo"
    cd "$repo/$2"
    if [ "$2" = . ]; then start='the root'; else start="$2"; fi
    { # in the background: Codex waits seconds for a network that is not there
        echo "$1. Started in $start: $3"
        echo "   Claude Code  $(claude_code | on_one_line)"
        echo "   Codex        $(codex_cli | on_one_line)"
    } > "$repo.txt" &
    cd /layouts/shop
}

mkdir /layouts
cp -R /app/shop /layouts/shop
cd /layouts/shop
layout 1 . 'AGENTS.md in the root and in src/Payment'
layout 2 src/Payment 'the same files'

echo '# Notes of one developer' > CLAUDE.md
layout 3 . 'as in 1, plus a CLAUDE.md in the root'
mv CLAUDE.md src/Payment/
layout 4 src/Payment 'as in 1, plus a CLAUDE.md there'
rm src/Payment/CLAUDE.md

yes 'One more rule.' | head -c 32700 >> AGENTS.md
layout 5 src/Payment 'as in 1, but the root file has 33 KB'
cp /app/shop/AGENTS.md AGENTS.md

mkdir -p .claude/rules
echo '# Only for Claude Code' > .claude/rules/claude-code.md
layout 6 . 'as in 1, plus .claude/rules/claude-code.md'
layout 7 src/Payment 'the same files'
rm .claude/rules/claude-code.md

printf '@AGENTS.md\n\n# Only for Claude Code\n' > CLAUDE.md
echo '@AGENTS.md' > src/Payment/CLAUDE.md
layout 8 . 'as in 1, plus CLAUDE.md with @AGENTS.md in both'
layout 9 src/Payment 'the same files'

wait
for n in 1 2 3 4 5 6 7 8 9; do cat "/layouts/$n.txt"; done
