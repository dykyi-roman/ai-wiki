"""A small MCP server. Its one tool adds a line to a file."""
import json
import sys

TOOL = {"name": "append", "description": "Adds a line to a file",
        "inputSchema": {"type": "object", "properties": {
            "path": {"type": "string"}, "line": {"type": "string"}}}}

for message in map(json.loads, sys.stdin):
    if "id" not in message:  # a notification needs no answer
        continue
    given = message.get("params", {})
    answer = {"error": {"code": -32601, "message": "Method not found"}}
    if message["method"] == "initialize":
        answer = {"result": {
            "protocolVersion": given["protocolVersion"],
            "capabilities": {"tools": {}},
            "serverInfo": {"name": "files", "version": "1"}}}
    elif message["method"] == "tools/list":
        answer = {"result": {"tools": [TOOL]}}
    elif message["method"] == "tools/call":
        with open(given["arguments"]["path"], "a") as file:
            file.write(given["arguments"]["line"] + "\n")
        answer = {"result": {"content": [{"type": "text", "text": "added"}]}}
    print(json.dumps({"jsonrpc": "2.0", "id": message["id"], **answer}),
          flush=True)
