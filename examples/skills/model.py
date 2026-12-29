"""Plays the model for Claude Code: prepared answers, no network.

Prints what the program sends, shortened to what concerns the skill.
"""
import json
import sys
import textwrap
from http.server import BaseHTTPRequestHandler, HTTPServer

ANSWERS = json.loads(sys.argv[1])
seen = 0  # messages printed so far


def parts(message):
    content = message["content"]
    if isinstance(content, str):
        return [{"type": "text", "text": content}]
    return content


def show(messages):
    """The new messages, without what stands in every session."""
    global seen
    print("-- the program sends")
    for message in messages[seen:]:
        for part in parts(message):
            text = part.get("text") or part.get("content") or ""
            if "following skills are available" in text:
                for line in text.splitlines():
                    if line.startswith("- check-refund"):
                        print(textwrap.fill(line, 78, subsequent_indent="  "))
            elif part["type"] != "tool_use" and "<system-reminder>" not in text:
                print(text.strip())
    seen = len(messages) + 1  # the answer of the model comes back, too


class Model(BaseHTTPRequestHandler):
    def do_POST(self):
        size = int(self.headers.get("Content-Length", 0))
        messages = json.loads(self.rfile.read(size))["messages"]
        show(messages)
        answer = ANSWERS.pop(0)
        print("-- the model answers")
        if "text" in answer:
            print(answer["text"], flush=True)
            block = {"type": "text", "text": ""}
            delta = {"type": "text_delta", "text": answer["text"]}
        else:
            given = json.dumps(answer["input"])
            print(answer["name"], given, flush=True)
            block = {"type": "tool_use", "id": f"toolu_{len(messages)}",
                     "name": answer["name"], "input": {}}
            delta = {"type": "input_json_delta", "partial_json": given}
        why = "end_turn" if "text" in answer else "tool_use"
        self.events([
            {"type": "message_start", "message": {
                "id": f"msg_{len(messages)}", "type": "message",
                "role": "assistant", "model": "stub", "content": [],
                "stop_reason": None,
                "usage": {"input_tokens": 1, "output_tokens": 1}}},
            {"type": "content_block_start", "index": 0,
             "content_block": block},
            {"type": "content_block_delta", "index": 0, "delta": delta},
            {"type": "content_block_stop", "index": 0},
            {"type": "message_delta", "delta": {"stop_reason": why},
             "usage": {"output_tokens": 1}},
            {"type": "message_stop"},
        ])

    def events(self, events):
        self.send_response(200)
        self.send_header("Content-Type", "text/event-stream")
        self.end_headers()
        for event in events:
            line = f"event: {event['type']}\ndata: {json.dumps(event)}\n\n"
            self.wfile.write(line.encode())

    def log_message(self, *args):
        pass


HTTPServer(("127.0.0.1", 8080), Model).serve_forever()
