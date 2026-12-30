"""Plays the model for Claude Code and Codex: prepared answers, no network.

model.py PORT PLAN LOG: the plan holds a brief and the steps of two agents,
calls first and a text at the end. Every request is kept in the log, because
the requests show what has reached the main agent and what the subagent.
"""
import json
import re
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

PLAN, LOG = json.loads(sys.argv[2]), sys.argv[3]
USAGE = {"input_tokens": 1, "output_tokens": 1, "total_tokens": 2}


def claude(step, n):
    """A step in the form of Anthropic's Messages API."""
    if "text" in step:
        block, stop = {"type": "text", "text": ""}, "end_turn"
        delta = {"type": "text_delta", "text": step["text"]}
    else:
        stop, given = "tool_use", json.dumps(step["input"])
        block = {"type": stop, "id": f"call_{n}", "name": step["tool"],
                 "input": {}}
        delta = {"type": "input_json_delta", "partial_json": given}
    message = {"id": f"m{n}", "type": "message", "role": "assistant",
               "model": "played", "content": [], "stop_reason": None,
               "usage": USAGE}
    yield {"type": "message_start", "message": message}
    yield {"type": "content_block_start", "index": 0, "content_block": block}
    yield {"type": "content_block_delta", "index": 0, "delta": delta}
    yield {"type": "content_block_stop", "index": 0}
    yield {"type": "message_delta", "delta": {"stop_reason": stop},
           "usage": USAGE}
    yield {"type": "message_stop"}


def codex(step, n):
    """The same in the form of OpenAI's Responses API."""
    if "text" in step:
        item = {"type": "message", "role": "assistant", "id": f"m{n}",
                "content": [{"type": "output_text", "text": step["text"]}]}
    elif isinstance(step["input"], str):  # a patch is sent as plain text
        item = {"type": "custom_tool_call", "call_id": f"call_{n}",
                "name": step["tool"], "input": step["input"]}
    else:
        item = {"type": "function_call", "call_id": f"call_{n}",
                "name": step["tool"], "arguments": json.dumps(step["input"])}
        if "group" in step:
            item["namespace"] = step["group"]
    yield {"type": "response.created", "response": {"id": f"r{n}"}}
    yield {"type": "response.output_item.done", "output_index": 0,
           "item": item}
    yield {"type": "response.completed",
           "response": {"id": f"r{n}", "usage": USAGE}}


class Model(BaseHTTPRequestHandler):
    def do_POST(self):
        size = int(self.headers["Content-Length"])
        request = json.loads(self.rfile.read(size))
        items = request.get("messages") or request["input"]
        # The subagent reads the brief in a message. In the conversation of
        # the main agent it stands in a call, and calls are left out here.
        read = [item for item in items if item.get("role") != "assistant"
                and item.get("type") != "function_call"]
        who = "subagent" if PLAN["brief"] in json.dumps(read) else "main"
        with open(LOG, "a") as log:
            log.write(json.dumps({"who": who, "request": request}) + "\n")
        results = r'"type": "(?:tool_result|\w+_output)"'
        n = len(re.findall(results, json.dumps(items)))
        step = PLAN[who][min(n, len(PLAN[who]) - 1)]
        self.send_response(200)
        self.send_header("Content-Type", "text/event-stream")
        self.end_headers()
        for event in (claude if "messages" in request else codex)(step, n):
            line = f"event: {event['type']}\ndata: {json.dumps(event)}\n\n"
            self.wfile.write(line.encode())

    def log_message(self, *args):
        pass


ThreadingHTTPServer(("127.0.0.1", int(sys.argv[1])), Model).serve_forever()
