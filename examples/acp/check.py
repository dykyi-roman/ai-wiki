"""Checks agent.php: python3 check.py schema.json out.txt

1. Every message in out.txt against the JSON schema of version 1.
2. The same prompt with the official Python SDK as the editor. The user allows
   the edit, then, in a second session, cancels the turn instead of answering.
"""
import asyncio
import json
import pathlib
import re
import sys

from acp import PROTOCOL_VERSION, Client, spawn_agent_process
from acp.schema import AllowedOutcome, DeniedOutcome, RequestPermissionResponse, TextContentBlock
from jsonschema import Draft202012Validator

SCHEMA = json.loads(pathlib.Path(sys.argv[1]).read_text())
RULE = {  # method and part of the exchange => name of the definition
    (d["x-method"], re.search(r"(Request|Response|Notification)$", name)[0]): name
    for name, d in SCHEMA["$defs"].items() if "x-method" in d
}


def errors(name: str, value: object) -> list[str]:
    rule = {"$defs": SCHEMA["$defs"], "$ref": f"#/$defs/{name}"}
    return [e.message for e in Draft202012Validator(rule).iter_errors(value)]


def check_messages(text: str) -> None:
    good, open_requests = 0, {}
    for side, body in re.findall(r"^(editor|agent) -> \w+\n(\{.*?^\})$", text, re.M | re.S):
        message = json.loads(body)
        bad = [e.message for e in Draft202012Validator(SCHEMA).iter_errors(message)]
        if "method" in message:
            part = "Request" if "id" in message else "Notification"
            bad += errors(RULE[message["method"], part], message["params"])
            if part == "Request":
                open_requests[message["id"]] = message["method"]
        else:
            bad += errors(RULE[open_requests.pop(message["id"]), "Response"], message["result"])
        if bad:
            sys.exit(f"{side}: {body}\n" + "\n".join(bad))
        good += 1
    print(f"schema: {good} messages, all valid")


class Editor(Client):
    agent = None  # the connection, set in play()
    cancels = False

    async def session_update(self, session_id, update, **kwargs):
        print("sdk: update", type(update).__name__, getattr(update, "status", None) or "")

    async def request_permission(self, options, session_id, tool_call, **kwargs):
        print("sdk: permission for", tool_call.tool_call_id, [o.kind for o in options])
        if self.cancels:
            await self.agent.cancel(session_id=session_id)
            return RequestPermissionResponse(outcome=DeniedOutcome(outcome="cancelled"))
        chosen = next(o.option_id for o in options if o.kind == "allow_once")
        return RequestPermissionResponse(outcome=AllowedOutcome(outcome="selected", option_id=chosen))


async def play() -> None:
    shop = pathlib.Path("/tmp/shop")
    shop.mkdir(exist_ok=True)
    refund = shop / "refund.php"
    text = TextContentBlock(type="text", text="Customers now have 30 days to ask for a refund")
    editor = Editor()
    async with spawn_agent_process(editor, "php", "/app/agent.php") as (agent, _):
        editor.agent = agent
        await agent.initialize(protocol_version=PROTOCOL_VERSION)
        for editor.cancels in (False, True):
            refund.write_text("<?php\n\nreturn $days > 14 ? 'too late' : 'refund';\n")
            session = await agent.new_session(cwd=str(shop), mcp_servers=[])
            answer = await agent.prompt(session_id=session.session_id, prompt=[text])
            print("sdk: stop reason", answer.stop_reason, "·", refund.read_text().splitlines()[-1])


check_messages(pathlib.Path(sys.argv[2]).read_text())
asyncio.run(play())
