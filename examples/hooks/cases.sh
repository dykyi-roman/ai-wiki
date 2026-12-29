#!/bin/sh
# Plays both hooks the events that Claude Code sends, one case after another.
# Runs in the container of run.sh. "missed": the change gets past this hook.
mkdir -p /home/dev && cp -R /app/shop /home/dev/shop && cd /home/dev/shop || exit 1
export CLAUDE_PROJECT_DIR=/home/dev/shop
export GIT_AUTHOR_NAME=shop GIT_AUTHOR_EMAIL=shop@example.com
export GIT_COMMITTER_NAME=shop GIT_COMMITTER_EMAIL=shop@example.com
old=migrations/001_orders.sql
new=migrations/002_status.sql

report() { # exit code, title, message (printed when it is another one)
    printf 'exit %s  %s\n' "$1" "$2"
    if [ -n "$3" ] && [ "$3" != "$last" ]; then printf '    %s\n' "$3"; last=$3; fi
}
edit() { # title, path of the file to edit
    said=$(sed "s|/home/dev/shop/$old|$2|" /app/event.json \
        | php .claude/hooks/before-edit.php 2>&1)
    report "$?" "$1" "$said"
}
stop() { # title
    said=$(echo '{"hook_event_name":"Stop","stop_hook_active":false}' \
        | sh .claude/hooks/before-stop.sh 2>&1)
    report "$?" "$1" "$said"
}

git init -q -b main && git add -A && git commit -qm 'released: 001'

echo '== before-edit.php, before each Edit and Write'
edit "$old, released" "$PWD/$old"
ln -s "$PWD/migrations" /tmp/link
edit 'the same file through a link' /tmp/link/001_orders.sql
edit "$new, new" "$PWD/$new"
edit 'src/Order.php' "$PWD/src/Order.php"
said=$(echo '{"tool_name":"apply_patch","tool_input":{"command":"*** Begin"}}' \
    | php .claude/hooks/before-edit.php 2>&1)
report "$?" 'an edit in the form of Codex, without file_path' "$said"
rm "$old"
edit "$old, deleted first: missed" "$PWD/$old"

echo '== before-stop.sh, before the agent finishes'
stop "$old deleted"
git checkout -q main -- "$old"
sed -i 's/INT/BIGINT/' "$old"
stop "$old changed with sed"
git checkout -q main -- "$old"
echo 'ALTER TABLE orders ADD status TEXT;' > "$new"
stop "$old restored, $new added"
git checkout -q -b feature && git add -A && git commit -qm 'feature: 002'
git checkout -q main
echo 'SELECT 3;' > migrations/003_colleague.sql
git add -A && git commit -qm 'released: 003' && git checkout -q feature
stop 'a branch older than main, nothing released touched'
git checkout -q main
sed -i 's/INT/BIGINT/' "$old" && git commit -qam 'on main'
stop "$old changed in a commit on main: missed"
