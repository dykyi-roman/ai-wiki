#!/bin/sh
# Installs two tokenizers in Docker, downloads their vocabularies once, runs both scripts
# without a network and saves their output. Packages and vocabularies stay in the Docker
# volume "wiki-tokens" (docker volume rm wiki-tokens removes them).
set -eu
dir="$(cd "$(dirname "$0")" && pwd)"
image=python:3.14.11-slim
commit=c93e56b88723044caa5fb44d752795e41f7a0cc8
export QWEN="https://huggingface.co/Qwen/Qwen4-35B-A3B/resolve/$commit/tokenizer-compat/tokenizer.json"

docker run --rm -e QWEN -e TIKTOKEN_CACHE_DIR=/cache -e PYTHONPATH=/cache/lib \
    -v wiki-tokens:/cache "$image" sh -euc '
    [ -f /cache/ready ] && exit 0
    pip install --quiet --disable-pip-version-check --root-user-action=ignore --target /cache/lib \
        tiktoken==0.14.0 tokenizers==1.0.1
    python -c "import tiktoken; tiktoken.get_encoding(\"o200k_base\")"
    python -c "import os, urllib.request as u; u.urlretrieve(os.environ[\"QWEN\"], \"/cache/qwen4.json\")"
    touch /cache/ready'

run() {
    docker run --rm --network none -e TIKTOKEN_CACHE_DIR=/cache -e PYTHONPATH=/cache/lib \
        -v wiki-tokens:/cache:ro -v "$dir":/app:ro -w /app "$image" python "$1"
}
run merge.py > "$dir/merge.txt"
run count.py > "$dir/out.txt"
cat "$dir/merge.txt" "$dir/out.txt"
