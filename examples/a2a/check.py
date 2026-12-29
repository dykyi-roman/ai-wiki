"""Plays the support agent with the official Python SDK against server.php."""
import asyncio
from importlib.metadata import version

import httpx
from a2a.client import ClientConfig, create_client
from a2a.helpers import get_data_parts, get_message_text, new_text_message
from a2a.types import GetTaskRequest, Role, SendMessageRequest, TaskState
from a2a.utils.errors import TaskNotFoundError, UnsupportedOperationError

HOME = "http://agent.shipping.example"


def token_of_the_shop(request: httpx.Request) -> httpx.Request:
    """The token goes to the address it was issued for and nowhere else."""
    if request.url == f"{HOME}/rpc":
        request.headers["Authorization"] = "Bearer token-of-the-shop"
    return request


async def main() -> None:
    http = httpx.AsyncClient(auth=token_of_the_shop)
    client = await create_client(HOME, ClientConfig(httpx_client=http))
    print("a2a-sdk", version("a2a-sdk"))

    async def send(text: str, task=None):
        ids = {"task_id": task.id, "context_id": task.context_id} if task else {}
        message = new_text_message(text, role=Role.ROLE_USER, **ids)
        async for event in client.send_message(SendMessageRequest(message=message)):
            task = event.task
        return task

    task = await send("Nobody was at home for A-1042. Please come again.")
    print(TaskState.Name(task.status.state), get_message_text(task.status.message))
    task = await send("2026-12-30, please.", task)
    print(TaskState.Name(task.status.state), get_data_parts(task.artifacts[0].parts))

    try:
        await send("Better 2026-12-31.", task)
    except UnsupportedOperationError as error:
        print("UnsupportedOperationError", error)
    try:
        await client.get_task(GetTaskRequest(id="task-0"))
    except TaskNotFoundError as error:
        print("TaskNotFoundError", error)
    await client.close()


asyncio.run(main())
