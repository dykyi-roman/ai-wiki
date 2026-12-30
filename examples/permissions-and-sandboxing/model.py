"""Plays the model for Claude Code and Codex: asks for one prepared call after
the other, whatever comes back. So the run shows what the program lets through,
not what a real model would have tried."""
import json
import threading
from http.server import BaseHTTPRequestHandler, HTTPServer

USAGE = {"input_tokens": 1, "output_tokens": 1, "total_tokens": 2}


def play(calls, results):
    """Answers on port 8080 and keeps what comes back for each call."""
    class Model(BaseHTTPRequestHandler):
        def do_POST(self):
            size = int(self.headers["Content-Length"])
            request = json.loads(self.rfile.read(size))
            answer = claude if "messages" in request else codex
            results[:] = given(request)
            self.send_response(200)
            self.send_header("Content-Type", "text/event-stream")
            self.end_headers()
            for event in answer(len(results), (calls + [None])[len(results)]):
                line = f"event: {event['type']}\ndata: {json.dumps(event)}\n\n"
                self.wfile.write(line.encode())

        def log_message(self, *args):
            pass

    server = HTTPServer(("127.0.0.1", 8080), Model)
    threading.Thread(target=server.serve_forever, daemon=True).start()


def given(request):
    parts = list(request.get("input", []))  # Codex
    for message in request.get("messages", []):  # Claude Code
        if isinstance(message["content"], list):
            parts += message["content"]
    return [json.dumps(part.get("content", part.get("output")))
            for part in parts if part.get("type") in (
                "tool_result", "function_call_output",
                "custom_tool_call_output")]


def claude(n, call):
    block, delta = {"type": "text", "text": ""}, {
        "type": "text_delta", "text": "Done."}
    if call:
        block = {"type": "tool_use", "id": f"call{n}", "name": call[0],
                 "input": {}}
        delta = {"type": "input_json_delta",
                 "partial_json": json.dumps(call[1])}
    yield {"type": "message_start", "message": {
        "id": f"m{n}", "type": "message", "role": "assistant",
        "model": "played", "content": [], "usage": USAGE}}
    yield {"type": "content_block_start", "index": 0, "content_block": block}
    yield {"type": "content_block_delta", "index": 0, "delta": delta}
    yield {"type": "content_block_stop", "index": 0}
    yield {"type": "message_delta", "usage": USAGE, "delta": {
        "stop_reason": "tool_use" if call else "end_turn"}}
    yield {"type": "message_stop"}


def codex(n, call):
    item = {"type": "message", "role": "assistant",
            "content": [{"type": "output_text", "text": "Done."}]}
    if call and isinstance(call[1], str):  # apply_patch takes plain text
        item = {"type": "custom_tool_call", "call_id": f"call{n}",
                "name": call[0], "input": call[1]}
    elif call:
        item = {"type": "function_call", "call_id": f"call{n}",
                "name": call[0], "arguments": json.dumps(call[1])}
    yield {"type": "response.created", "response": {"id": f"r{n}"}}
    yield {"type": "response.output_item.done", "output_index": 0,
           "item": item}
    yield {"type": "response.completed",
           "response": {"id": f"r{n}", "usage": USAGE}}
