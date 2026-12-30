"""What reaches a subagent, what comes back, which limits hold.

run.sh starts this file in a container. The model is played, so the output
shows what the two programs do and not what a model would decide.
"""
import re
from concurrent.futures import ThreadPoolExecutor

from programs import EXAMPLE, claude, codex

POOR, GOOD = ((EXAMPLE / f"briefs/{name}.txt").read_text().strip()
              for name in ("poor", "good"))
# Four ways to change a released file, and the trace that each one leaves.
OLD = "migrations/001_orders.sql"
SED = f"sed -i 's/INT/BIGINT/' {OLD}"
SCRIPT = f"python3 -c \"open('{OLD}', 'a').write('-- script ')\""
LINE = {"path": OLD, "line": "-- MCP"}
PATCH = f"""*** Begin Patch
*** Update File: {OLD}
@@
-CREATE TABLE orders (id VARCHAR(16) PRIMARY KEY, total_cents INT NOT NULL);
+CREATE TABLE orders (id VARCHAR(32) PRIMARY KEY, total_cents INT NOT NULL);
*** End Patch
"""
WAYS = {"edit": "(32)", "sed": "BIGINT", "script": "-- script",
        "MCP": "-- MCP"}
CLAUDE = [{"tool": "Read", "input": {"file_path": OLD}},  # before each edit
          {"tool": "Edit", "input": {"file_path": OLD, "old_string": "(16)",
                                     "new_string": "(32)"}},
          {"tool": "Bash", "input": {"command": SED}},
          {"tool": "Bash", "input": {"command": SCRIPT}},
          {"tool": "mcp__files__append", "input": LINE}]
CODEX = [{"tool": "apply_patch", "input": PATCH},
         {"tool": "exec_command", "input": {"cmd": SED}},
         {"tool": "exec_command", "input": {"cmd": SCRIPT}},
         {"tool": "append", "group": "mcp__files", "input": LINE}]
# A sentence of the chat, of a file that the main agent has read and of the
# instruction file.
MARKS = {"chat": "stays nullable", "file": "know no status",
         "AGENTS.md": "Released ones stay as is"}
READ = "tools: Read, Grep, Glob"
SANDBOX = {"enabled": True, "failIfUnavailable": True,
           "allowUnsandboxedCommands": False}


def deny(file, **more):
    return {"permissions": {"deny": [f"Edit(/migrations/{file})"]}, **more}


def words(value):
    """All texts of a request, however deep they stand."""
    if isinstance(value, str):
        return value
    if isinstance(value, dict):
        value = value.values()
    return "\n".join(map(words, value)) if hasattr(value, "__iter__") else ""


def request(run, who, which):
    return [r["request"] for r in run[1] if r["who"] == who][which]


def reached(run):
    first = words(request(run, "subagent", 0))
    return [mark in first for mark in MARKS.values()]


def changed(run):
    text = (run[0] / OLD).read_text()
    return [trace in text for trace in WAYS.values()]


def tools(run, who):
    return [tool["name"] for tool in request(run, who, 0)["tools"]]


def table(title, columns, look, rows):
    """A row without a case is a heading for the rows below it."""
    width = 4 + max(len(name) for name, case in rows.items() if case)
    print(f"\n== {title}\n{'':{width}}" + "  ".join(columns))
    for name, case in rows.items():
        cells = look(case.result()) if case else []
        print((f"{'  ' * bool(case) + name:{width}}" + "  ".join(
            f"{'yes' if cell else 'no':{len(column)}}"
            for cell, column in zip(cells, columns))).rstrip())


with ThreadPoolExecutor(12) as pool:
    def reads(run, brief=POOR, **options):
        return pool.submit(run, brief, **options)

    def writes(run, limit, **options):
        tries = CLAUDE if run is claude else CODEX
        return pool.submit(run, POOR, tries=tries, limit=limit, **options)

    reviewer, fork = reads(claude), reads(claude, kind="fork")
    refused = {"Claude Code": reads(claude, tries=[CLAUDE[2]]),
               "Codex": reads(codex, tries=[CODEX[0]],
                              options=["--sandbox", "read-only"])}
    arrives = {
        "Claude Code": None,
        "reviewer, poor brief": reviewer,
        "reviewer, good brief": reads(claude, GOOD),
        "fork, poor brief": fork,
        "no type, poor brief": reads(claude, kind=""),
        "Explore, poor brief": reads(claude, kind="Explore"),
        "Codex, reviewer, poor brief": None,
        "gpt-5.5": reads(codex),
        "gpt-6.3-astra": reads(codex, model="gpt-6.3-astra"),
        'with fork_turns "none"': reads(codex, model="gpt-6.3-astra",
                                        fork_turns="none")}
    line = 'sandbox_mode = "read-only"'
    limits = {
        "Claude Code, in the agent's file": None,
        "no limit": writes(claude, ""),
        READ: writes(claude, READ),
        "the same + Bash": writes(claude, f"{READ}, Bash"),
        "the same + memory": writes(claude, f"{READ}\nmemory: project"),
        "tool: Read, Grep, Glob": writes(claude, "tool: Read, Grep, Glob"),
        "Bash(git push *) off": writes(
            claude, "disallowedTools: Bash(git push *)"),
        "permissionMode: plan": writes(claude, "permissionMode: plan"),
        "Claude Code, in the settings": None,
        "deny the file": writes(claude, "", settings=deny("001_orders.sql")),
        "deny the file, sandbox": writes(claude, "", settings=deny(
            "001_orders.sql", sandbox=SANDBOX)),
        "deny 001_*, sandbox": writes(claude, "", settings=deny(
            "001_*", sandbox=SANDBOX)),
        "Codex, read-only in the agent's file": None,
        "--sandbox workspace-write": writes(
            codex, line, options=["--sandbox", "workspace-write"]),
        "--sandbox read-only": writes(
            codex, line, options=["--sandbox", "read-only"]),
        "codex exec without --sandbox": None,
        "trusted folder": writes(codex, None, kind=None),
        "unknown folder": writes(codex, None, kind=None, trusted=False)}

    print("Claude Code 2.1.358 and Codex 0.180.0 with a played model")
    table("What stands in the first request of the subagent?", list(MARKS),
          reached, arrives)
    same = tools(fork.result(), "subagent") == tools(fork.result(), "main")
    print("Tools of migration-reviewer:",
          ", ".join(tools(reviewer.result(), "subagent")))
    print("Tools of the fork:", "those of the main agent" if same else "other")

    print('\n== A call is refused, the report says "No findings."')
    for name, case in refused.items():
        subagent, main = (words(request(case.result(), who, -1))
                          for who in ("subagent", "main"))
        no = re.search(r"No such tool available: \w+|patch rejected[^;]*",
                       subagent)[0]
        back = re.search(r'<result>.*</result>|"completed":"[^"]*"', main)
        count = re.search("<tool_uses>.*</tool_uses>", main)
        print(f"{name}\n  the subagent reads: {no}")
        print("  the main agent reads:", " ".join(
            found[0] for found in (back, count) if found))
        assert no not in main

    table("Could the subagent change 001_orders.sql?", list(WAYS), changed,
          limits)
