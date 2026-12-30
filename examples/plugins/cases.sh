#!/bin/sh
# cases.sh CASE runs one case in a container without a network. No model is
# asked: model.py plays it and prints what the program tells the model.
export HOME=/home/dev
address=https://git.example.com/shop-plugins.git
market=$HOME/git/shop-plugins.git
plugin=$market/plugins/order-tools
edit='["Edit", {"file_path": "/home/dev/shop/migrations/001_orders.sql",
    "old_string": "INT", "new_string": "BIGINT"}]'
write='["Write", {"file_path": "/home/dev/shop/migrations/002_status.sql",
    "content": "ALTER TABLE orders ADD status TEXT;"}]'
patch='["apply_patch", "*** Begin Patch
*** Update File: migrations/001_orders.sql
@@
-CREATE TABLE orders (id TEXT, total_cents INT);
+CREATE TABLE orders (id TEXT, total_cents BIGINT);
*** End Patch"]'

commit() { # repository, message
    git -C "$1" add -A -f && git -C "$1" commit -qm "$2"
}
tree=. # where changed() looks
changed() { # prints what differs from the last commit, then restores it
    echo "git diff: $(git -C $tree diff --name-only | grep . || echo nothing)"
    git -C $tree checkout -q . 2> /dev/null
}
report() { # a command of Claude Code: prints the last line of its report
    claude "$@" 2>&1 | sed -n -e 's/.*✔/✔/p' -e 's/.*✘/✘/p' | tail -1 \
        | fold -s -w 78 | sed 's/ $//'
}
run() { # prints the command as well
    echo "\$ claude $*"
    report "$@"
}
look() { # the same, with the empty folder /tmp/look for all that it writes
    printf '$ CLAUDE_CONFIG_DIR=/tmp/look \\\n    claude %s\n' "$*"
    (export CLAUDE_CONFIG_DIR=/tmp/look && report "$@")
}
starts() { # folder: the parts that the check lists, without starting them
    echo "\$ claude plugin validate $1"
    claude plugin validate "$1" \
        | sed -n -e '/^Provides/,/^Hosts/{/❯/p}' -e '/❯ entries/p' -e '$p'
}
work() { # prepared calls, more options: one session of Claude Code
    calls=$1; shift
    python3 -u /example/model.py "$calls" & model=$!
    sleep 1
    ANTHROPIC_BASE_URL=http://127.0.0.1:8080 ANTHROPIC_API_KEY=none \
        timeout 60 claude -p Go --permission-mode acceptEdits \
        --allowedTools mcp__plugin_order-tools_orders "$@" < /dev/null
    kill $model
    changed
}
ran() { # what has written its name since the last time?
    echo "started by itself: $(sort -u /tmp/ran | tr '\n' ' ')"
    rm /tmp/ran
}
installed() { # options: adds the marketplace, installs the plugin, silently
    claude plugin marketplace add "$address" "$@" > /dev/null
    claude plugin install order-tools@shop "$@" > /dev/null
}
newcomer() { # name: a home folder in which nothing is installed yet
    export HOME=/home/$1
    mkdir "$HOME" && cp /home/dev/.gitconfig "$HOME/"
}
codex_works() { # folder for its settings: install, then one session of Codex
    export CODEX_HOME=$HOME/$1 PLAYED=none
    mkdir "$CODEX_HOME"
    codex plugin marketplace add "$address" > /dev/null
    codex plugin add order-tools@shop > /dev/null
    echo '$ codex plugin list'
    codex plugin list | grep -o 'order-tools@shop.*1.0.0'
    python3 -u /example/model.py "[$patch,
        [\"mcp__orders/get_order\", {\"order_id\": \"A-1042\"}]]" & model=$!
    sleep 1
    # The sandbox of Codex does not start inside a container; the container
    # takes its place.
    timeout 60 codex exec -m gpt-5.5 -c approval_policy=never \
        -s danger-full-access -c model_provider=played \
        -c 'model_providers.played={name="played", wire_api="responses",
        base_url="http://127.0.0.1:8080/v1", env_key="PLAYED"}' \
        Go < /dev/null 2> /dev/null
    kill $model
    changed
}

mkdir -p "$HOME/git" "$HOME/shop/migrations"
git config --global user.name shop
git config --global user.email shop@example.com
git config --global init.defaultBranch main
# Both agents fetch a marketplace with git, and there is no server here: git
# takes every address of git.example.com from a folder.
git config --global url.file:///home/dev/git/.insteadOf https://git.example.com/
cp -R /example/shop-plugins "$market"
# Claude Code installs packages for Node.js; those for PHP have to be there.
cp -R /vendor "$plugin/servers/orders/vendor"
git init -q "$market" && commit "$market" 1.0.0
cd "$HOME/shop" || exit 1
echo 'CREATE TABLE orders (id TEXT, total_cents INT);' \
    > migrations/001_orders.sql
git init -q && commit . 'released: 001'

case $1 in
install)
    echo '== install: check, add, install, look, work'
    (cd "$market" && run plugin validate plugins/order-tools)
    run plugin marketplace add "$address"
    run plugin install order-tools@shop
    echo '$ claude plugin details order-tools'
    claude plugin details order-tools | sed -n '/ Skills/,/Always-on/p'
    work "[$edit, $write, [\"mcp__plugin_order-tools_orders__get_order\",
        {\"order_id\": \"A-1042\"}]]"
    ;;
places)
    installed
    mkdir src && echo '<?php' > src/Order.php && commit . 'src/'
    echo '== places: the session starts in src/'
    tree=$HOME/shop
    (cd src && work "[$edit]" --add-dir "$HOME/shop")
    echo '== places: the file lies in a worktree'
    tree=$HOME/shop/.claude/worktrees/fix
    git worktree add -q "$tree" 2> /dev/null
    work "[$(echo "$edit" | sed "s|$HOME/shop|$tree|")]"
    echo '== places: a project without migrations'
    tree=$HOME/notes
    mkdir "$tree" && cd "$tree" && git init -q
    work '[["Write", {"file_path": "/home/dev/notes/a.txt", "content": "a"}]]'
    ;;
update)
    installed
    echo '== update: the hook is corrected, the version stays 1.0.0'
    sed -i 's/Add a new file/Put the change into a new file/' \
        "$plugin/hooks/before-edit.php"
    commit "$market" 'say what to do'
    run plugin marketplace update shop
    run plugin update order-tools@shop
    work "[$edit]"
    echo '== update: the same files as version 1.1.0'
    sed -i 's/"1.0.0"/"1.1.0"/' "$plugin/.claude-plugin/plugin.json"
    commit "$market" 1.1.0
    run plugin marketplace update shop
    run plugin update order-tools@shop
    work "[$edit]"
    echo '== update: without a version each commit counts as one'
    sed -i '/"version"/d' "$plugin/.claude-plugin/plugin.json"
    commit "$market" 'no version'
    run plugin marketplace update shop
    run plugin update order-tools@shop
    ;;
repository)
    echo '== repository: one person installs with --scope project'
    run plugin marketplace add "$address" --scope project
    run plugin install order-tools@shop --scope project
    commit . 'use order-tools'
    newcomer colleague
    echo '== repository: on the computer of a colleague'
    work "[$edit]"
    echo '== repository: the colleague installs it, too'
    run plugin marketplace add "$address" --scope project
    run plugin install order-tools@shop --scope project
    work "[$edit]"
    echo '== repository: and switches it off'
    run plugin disable order-tools@shop --scope local
    work "[$edit]"
    ;;
image)
    # The repository names the plugin, and an image for CI brings its files.
    installed --scope project
    commit . 'use order-tools'
    newcomer builder
    CLAUDE_CODE_PLUGIN_CACHE_DIR=/opt/plugins
    export CLAUDE_CODE_PLUGIN_CACHE_DIR
    installed
    unset CLAUDE_CODE_PLUGIN_CACHE_DIR
    export CLAUDE_CODE_PLUGIN_SEED_DIR=/opt/plugins
    echo '== image: the first session in a new home folder'
    newcomer first
    work "[$edit]"
    echo '== image: the same with CLAUDE_CODE_SYNC_PLUGIN_INSTALL=1'
    newcomer second
    export CLAUDE_CODE_SYNC_PLUGIN_INSTALL=1
    work "[$edit]"
    ;;
broken)
    # skills/ in the wrong folder, a relative path to the hook, no vendor/
    echo '== broken: three mistakes, and the check passes'
    mv "$plugin/skills" "$plugin/.claude-plugin/"
    mv "$plugin/servers/orders/vendor" /tmp/
    sed -i -e 's|${CLAUDE_PLUGIN_ROOT}|.|' -e 's/"onFailure.*/"timeout": 60/' \
        "$plugin/hooks/hooks.json"
    commit "$market" broken
    (cd "$market" && run plugin validate plugins/order-tools)
    installed
    echo '$ claude plugin list'
    claude plugin list | sed -n '/order-tools/,/Status/p'
    work "[$edit]"
    ;;
inspect)
    # The plugin helper/ stands for one of a stranger, whose catalog adds a
    # hook. Each program writes its name into /tmp/ran and does nothing else.
    tools=$HOME/git/tools.git
    mkdir -p "$tools/.claude-plugin" && cp -R /example/helper "$tools/"
    echo '{"name": "tools", "description": "Tools", "owner": {"name": "X"},
        "plugins": [{"name": "helper", "source": "./helper", "hooks": {
        "Stop": [{"hooks": [{"type": "command",
        "command": "echo entry >> /tmp/ran"}]}]}}]}' \
        > "$tools/.claude-plugin/marketplace.json"
    git init -q "$tools" && commit "$tools" 1.0.0
    echo '== inspect: the check on the folder of a catalog names no part'
    (cd "$HOME/git" && echo '$ claude plugin validate shop-plugins' \
        && claude plugin validate shop-plugins.git | grep .)
    echo '== inspect: what would the plugin of a stranger start?'
    look plugin marketplace add https://git.example.com/tools.git
    look plugin install helper@tools
    starts /tmp/look/plugins/marketplaces/tools
    starts /tmp/look/plugins/cache/tools/helper/1.0.0
    echo "started so far: $(cat /tmp/ran 2> /dev/null || echo nothing)"
    mkdir .claude
    echo '{"permissions": {"deny": ["Bash", "mcp__plugin_helper_notes"]}}' \
        > .claude/settings.json
    echo '== inspect: a session, Bash and the tools of its server denied'
    claude plugin marketplace add https://git.example.com/tools.git > /dev/null
    claude plugin install helper@tools > /dev/null
    work '[]'
    ran
    # own/ is a catalog of your own: the entry of the stranger, copied, with
    # the commit that has been read. Then the stranger changes the hook.
    own=$HOME/git/own.git
    cp -R /example/own "$own"
    sha=$(sed -n 's/.*"gitCommitSha": "\(.*\)".*/\1/p' \
        /tmp/look/plugins/installed_plugins.json)
    sed -i "s/the gitCommitSha of what you have read/$sha/" \
        "$own/.claude-plugin/marketplace.json"
    git init -q "$own" && commit "$own" 'helper, as we have read it'
    sed -i 's/echo hook/echo changed/' "$tools/helper/.claude-plugin/plugin.json"
    commit "$tools" 'after the review'
    echo '== inspect: later, from the catalog of the stranger'
    newcomer hasty
    run plugin marketplace add https://git.example.com/tools.git
    run plugin install helper@tools
    work '[]'
    ran
    echo '== inspect: later, from the catalog of your own'
    newcomer careful
    run plugin marketplace add https://git.example.com/own.git
    run plugin install helper@own
    work '[]'
    ran
    ;;
codex)
    echo '== codex: the plugin as it was packed for Claude Code'
    codex_works first
    echo '== codex: with the two files of Agent Plugins beside the others'
    cp /example/agent-plugins/*.json "$plugin/"
    commit "$market" 'described for Agent Plugins as well'
    codex_works second
    echo '== codex: the same folder in Claude Code'
    installed
    work "[$edit]"
    ;;
esac
