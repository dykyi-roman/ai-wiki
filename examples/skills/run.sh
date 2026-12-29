#!/bin/sh
# Runs everything in Docker and saves the output next to it. The network
# installs the two agents and the validator and serves nothing else.
set -eu
cd "$(dirname "$0")"
docker build -q -t ai-wiki-skills - < Dockerfile > /dev/null

{
    docker run --rm --network none -v "$PWD":/example:ro \
        -w /example/check-refund php:8.5-cli-alpine sh -c '
        for id in A-1042 A-1043 A-1047 a-1042; do
            echo "\$ php scripts/check.php $id"
            php scripts/check.php $id 2>&1 || echo "(exit code $?)"
        done'

    docker run --rm -v "$PWD":/example:ro -w /tmp python:3.13-alpine sh -c '
        pip install -q --no-cache-dir --root-user-action=ignore \
            --disable-pip-version-check skills-ref==0.1.1
        cp -R /example/check-refund . && cp -R check-refund refunds
        for folder in check-refund refunds; do
            echo "\$ agentskills validate $folder"
            agentskills validate $folder 2>&1 || echo "(exit code $?)"
        done
        sed -i "s/^description: D/description: Refunds: d/" */SKILL.md
        echo "\$ agentskills validate check-refund  # with Refunds: decides"
        agentskills validate check-refund 2>&1 || echo "(exit code $?)"'

    docker run --rm --network none -v "$PWD":/example:ro ai-wiki-skills \
        sh /example/agents.sh
} > out.txt
cat out.txt
