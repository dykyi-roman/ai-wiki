# The PHP packages of the order server, in the versions of its composer.lock.
FROM composer:2 AS packages
COPY shop-plugins/plugins/order-tools/servers/orders/composer.* ./
RUN composer install --quiet --no-interaction

# Two agents in fixed versions.
FROM node:24-slim AS agents
RUN npm install -g --no-fund --no-audit \
    @anthropic-ai/claude-code@2.1.358 @openai/codex@0.180.0

# PHP for the plugin, git for the marketplace, Python for the played model.
FROM php:8.5-cli
RUN apt-get update && apt-get install -y --no-install-recommends \
    git python3 && rm -rf /var/lib/apt/lists/*
COPY --from=agents /usr/local/ /usr/local/
COPY --from=packages /app/vendor /vendor
