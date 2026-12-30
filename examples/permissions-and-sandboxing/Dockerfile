# Two agents in fixed versions: another version may stop or miss other calls.
FROM node:24-slim
# Claude Code builds its sandbox on Linux from bubblewrap and socat.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        bubblewrap ca-certificates git python3 socat \
    && rm -rf /var/lib/apt/lists/*
RUN npm install -g --no-fund --no-audit \
    @anthropic-ai/claude-code@2.1.358 @openai/codex@0.180.0
