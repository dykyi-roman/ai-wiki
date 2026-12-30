"""Plays the model for Claude Code and Codex: prepared calls, no network.

model.py CALLS, for example '[["Read", {"file_path": "a.txt"}]]'
Prints which parts of the plugin the first request names, then each call and
what the program answers to it.
"""
import json
import re
import sys
import textwrap
from http.server import BaseHTTPRequestHandler, HTTPServer

CALLS = json.loads(sys.argv[1], strict=False)  # a patch has many lines
done = None  # number of calls the program has answered


def answers(body):
    for message in body.get("messages", []):  # Claude Code
        for part in message["content"]:
            if isinstance(part, dict) and part["type"] == "tool_result":
                text = part["content"]
                yield text if isinstance(text, str) else text[0]["text"]
    for item in body.get("input", []):  # Codex
        if item.get("type", "").endswith("_output"):
            text = item["output"]
            yield text if isinstance(text, str) else text[-1]["text"]


def claude(call):
    block = {"type": "text", "text": ""}
    delta = {"type": "text_delta", "text": "Done."}
    if call:
        block = {"type": "tool_use", "id": f"call_{done}", "name": call[0],
                 "input": {}}
        delta = {"type": "input_json_delta",
                 "partial_json": json.dumps(call[1])}
    usage = {"input_tokens": 1, "output_tokens": 1}
    return [
        {"type": "message_start", "message": {
            "id": f"msg_{done}", "type": "message", "role": "assistant",
            "model": "played", "content": [], "usage": usage}},
        {"type": "content_block_start", "index": 0, "content_block": block},
        {"type": "content_block_delta", "index": 0, "delta": delta},
        {"type": "content_block_stop", "index": 0},
        {"type": "message_delta", "usage": usage,
         "delta": {"stop_reason": "tool_use" if call else "end_turn"}},
        {"type": "message_stop"}]


def codex(call):
    item = {"type": "message", "role": "assistant",
            "content": [{"type": "output_text", "text": "Done."}]}
    if call and isinstance(call[1], str):  # a patch
        item = {"type": "custom_tool_call", "call_id": f"call_{done}",
                "name": call[0], "input": call[1]}
    elif call:  # a tool of an MCP server, "mcp__orders/get_order"
        server, tool = call[0].split("/")
        item = {"type": "function_call", "call_id": f"call_{done}",
                "namespace": server, "name": tool,
                "arguments": json.dumps(call[1])}
    usage = {"input_tokens": 1, "output_tokens": 1, "total_tokens": 2}
    return [
        {"type": "response.output_item.done", "output_index": 0, "item": item},
        {"type": "response.completed",
         "response": {"id": f"r_{done}", "usage": usage}}]


def show(text):
    print(textwrap.fill(" ".join(text.split())[:260], 78,
                        break_long_words=False, break_on_hyphens=False))


class Model(BaseHTTPRequestHandler):
    def do_POST(self):
        global done
        raw = self.rfile.read(int(self.headers["Content-Length"])).decode()
        body = json.loads(raw)
        if done is None:
            names = re.findall(r"(?:mcp__plugin_)?order-tools[:_][\w-]+", raw)
            print("the request names", *sorted(set(names)) or ["none"],
                  sep="\n  ")
        given = list(answers(body))
        for answer in given[done or 0:]:
            show(answer)
        done = len(given)
        call = CALLS[done] if done < len(CALLS) else None
        if call:
            aim = call[1].splitlines()[1] if isinstance(call[1], str) \
                else next(iter(call[1].values()))
            show(f"> {call[0]} {aim}")
        self.send_response(200)
        self.send_header("Content-Type", "text/event-stream")
        self.end_headers()
        for event in (codex if "input" in body else claude)(call):
            line = f"event: {event['type']}\ndata: {json.dumps(event)}\n\n"
            self.wfile.write(line.encode())

    def log_message(self, *args):
        pass


HTTPServer(("127.0.0.1", 8080), Model).serve_forever()
