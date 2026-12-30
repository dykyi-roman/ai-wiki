# Both programs in fixed versions, and what their sandboxes need.
FROM node:24-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git ca-certificates python3 bubblewrap socat ripgrep \
    && rm -rf /var/lib/apt/lists/*
RUN npm install -g --no-fund --no-audit \
    @anthropic-ai/claude-code@2.1.358 @openai/codex@0.180.0
