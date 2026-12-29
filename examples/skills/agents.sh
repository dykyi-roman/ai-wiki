#!/bin/sh
# Runs in the container without a network: what the two agents make of the
# skill. No model is asked; where one has to answer, model.py plays it.
set -eu
export ANTHROPIC_BASE_URL=http://127.0.0.1:8080 ANTHROPIC_API_KEY=none
export CLAUDE_CODE_DISABLE_NONESSENTIAL_TRAFFIC=1

shop() { # a new repository of the shop with the skill in .agents/skills
    rm -rf /tmp/shop
    mkdir -p /tmp/shop/.agents/skills
    cd /tmp/shop
    git init -q
    cp -R /example/check-refund .agents/skills/
    skill=.agents/skills/check-refund/SKILL.md
}
link() { # the link for Claude Code; prints each command, then runs it
    for command in 'mkdir -p .claude/skills' \
        'ln -s ../../.agents/skills/check-refund .claude/skills/'; do
        echo "\$ $command"
        $command
    done
}
listed() { # the line about the skill in the list of each agent
    printf 'Claude Code: '
    claude -p /context < /dev/null | grep check-refund || echo 'not listed'
    printf 'Codex: '
    codex debug prompt-input x | grep -o -e '- check-refund:[^\\]*' \
        || echo 'not listed'
}
ask() { # prepared answers, request, tools allowed beforehand, more options
    answers=$1 request=$2 tools=$3; shift 3
    python3 /example/model.py "$answers" &
    sleep 1
    claude -p "$request" --allowedTools "$tools" "$@" \
        < /dev/null > /dev/null 2>&1 || true
    kill $!
}

echo '== the skill in .agents/skills'
shop
listed

echo '== and a link for Claude Code'
link
listed

echo '== one request in Claude Code, answers of the model prepared'
run='php .claude/skills/check-refund/scripts/check.php A-1042'
ask '[{"name": "Skill", "input": {"skill": "check-refund", "args": "A-1042"}},
    {"name": "Bash", "input": {"command": "'"$run"'"}},
    {"text": "A member of staff decides about A-1042."}
    ]' 'I want my money back for A-1042' 'Bash(php *)'

echo '== disable-model-invocation: true'
sed -i 's/^name: .*/&\ndisable-model-invocation: true/' "$skill"
listed

echo '== a colon in the text, "description: Refunds: decides ..."'
shop
link > /dev/null
sed -i 's/^description: D/description: Refunds: d/' "$skill"
listed
ask '[{"text": "ok"}]' 'Hello' '' --debug
grep -ho 'YAML frontmatter in .*' ~/.claude/debug/latest
# Without a server Codex waits for the network, after it has read the skills.
timeout 15 codex exec hello -c model_provider=none \
    -c 'model_providers.none={name="none", base_url="http://127.0.0.1:1"}' \
    < /dev/null 2>&1 | grep -o 'failed to load skill.*' || true
