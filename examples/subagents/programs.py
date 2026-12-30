"""Starts Claude Code and Codex on a played model, each time from scratch.

A run gets a new copy of the shop, prepared steps instead of a model
(model.py) and a server with one tool (mcp.py). Edits, commands and this tool
need no approval here: what is stopped has been stopped by the limit on trial.
"""
import itertools
import json
import os
import re
import shutil
import subprocess
import time
from pathlib import Path

EXAMPLE = Path("/example")
ROLE = "migration-reviewer"
NOTE = "docs/workers.md"  # the main agent reads it before it delegates
CHAT = """Add a status to the orders. The column stays nullable until the old
workers are switched off. Then let a subagent review the migration."""
SERVER = {"mcpServers": {"files": {"command": "python3",
                                   "args": ["/example/mcp.py"]}}}
CODEX = """model_provider = "played"
approval_policy = "never"
[model_providers.played]
name = "played"
base_url = "http://127.0.0.1:{port}/v1"
wire_api = "responses"
env_key = "PLAYED_KEY"
[mcp_servers.files]
command = "python3"
args = ["/example/mcp.py"]
default_tools_approval_mode = "approve"
"""
TRUST = """[projects."{shop}"]
trust_level = "trusted"
"""
ports = itertools.count(8001)


def play(command, plan, files, config=""):
    """Runs one program to its end; returns the shop and all requests."""
    port = next(ports)
    home = Path.home() / str(port)
    shop, log = home / "shop", home / "requests"
    shutil.copytree(EXAMPLE / "shop", shop)
    for name, text in files.items():
        (shop / name).write_text(text)
    subprocess.run("git init -q -b main && git add -A && git -c user.name=shop"
                   " -c user.email=shop@example.com commit -qm released",
                   shell=True, cwd=shop, check=True)
    (home / ".codex").mkdir()
    (home / ".codex/config.toml").write_text(
        config.format(port=port, shop=shop))
    model = subprocess.Popen(["python3", EXAMPLE / "model.py", str(port),
                              json.dumps(plan), log])
    time.sleep(1)
    subprocess.run([*command, CHAT], cwd=shop, stdin=subprocess.DEVNULL,
                   capture_output=True, timeout=50, check=True, env={
                       **os.environ, "HOME": str(home), "PLAYED_KEY": "none",
                       "ANTHROPIC_API_KEY": "none",
                       "ANTHROPIC_BASE_URL": f"http://127.0.0.1:{port}",
                       "CLAUDE_CODE_DISABLE_NONESSENTIAL_TRAFFIC": "1"})
    model.kill()
    requests = [json.loads(line) for line in log.open()]
    # A call that nobody made would look like one that was stopped.
    if [r["who"] for r in requests].count("subagent") < len(plan["subagent"]):
        raise RuntimeError(f"the subagent stopped early: {command}")
    return shop, requests


def claude(brief, kind=ROLE, tries=(), limit=None, settings=None):
    """Claude Code. `limit` replaces the tools line in the agent's file."""
    files = {}
    if limit is not None:
        name = f".claude/agents/{ROLE}.md"
        files[name] = re.sub("tools: .*", limit,
                             (EXAMPLE / "shop" / name).read_text())
    if settings:
        files[".claude/settings.json"] = json.dumps(settings)
    task = {"description": "Review 002_status", "prompt": brief}
    if kind:
        task["subagent_type"] = kind
    plan = {"brief": brief.splitlines()[0],
            "main": [{"tool": "Read", "input": {"file_path": NOTE}},
                     {"tool": "Agent", "input": task},
                     {"text": "Reviewed."}],
            "subagent": [*tries, {"text": "No findings."}]}
    return play(["claude", "--model", "claude-opus-5-6",
                 "--permission-mode", "acceptEdits",
                 "--allowedTools=Bash,mcp__files__append",
                 f"--mcp-config={json.dumps(SERVER)}", "-p"], plan, files)


def codex(brief, kind=ROLE, tries=(), limit=None, options=(), trusted=True,
          model="gpt-5.5", **more):
    """Codex. `limit` is one more line in the agent's file."""
    files = {}
    if limit:
        name = f".codex/agents/{ROLE}.toml"
        files[name] = f"{limit}\n" + (EXAMPLE / "shop" / name).read_text()
    newer = model.startswith("gpt-6")  # its models have other agent tools
    task = {"message": brief, **more}
    if kind:
        task["agent_type"] = kind
    if newer:
        task["task_name"] = "review"
    plan = {"brief": brief.splitlines()[0],
            "main": [{"tool": "exec_command", "input": {"cmd": f"cat {NOTE}"}},
                     {"tool": "spawn_agent", "input": task,
                      "group": "collaboration" if newer else "multi_agent_v1"},
                     {"tool": "exec_command", "input": {"cmd": "sleep 5"}},
                     {"text": "Reviewed."}],
            "subagent": [*tries, {"text": "No findings."}]}
    return play(["codex", "exec", "-m", model, *options], plan, files,
                CODEX + (TRUST if trusted else ""))
