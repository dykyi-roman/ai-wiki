<?php

declare(strict_types=1);

// The shipping partner: an A2A 1.0 server over JSON-RPC, without libraries.
// PHP's own web server runs it: php -S 127.0.0.1:80 server.php

// Stands in for the partner's customers and the tokens they were given.
const CLIENTS = [
    'Bearer token-of-the-shop' => 'shop',
    'Bearer token-of-the-florist' => 'florist',
];

if ($_SERVER['REQUEST_URI'] === '/.well-known/agent-card.json') {
    $card = file_get_contents(__DIR__ . '/agent-card.json');
    header('Content-Type: application/json');
    header('Cache-Control: max-age=3600');
    header('ETag: "' . md5($card) . '"');
    exit($card);
}
if ($_SERVER['REQUEST_URI'] !== '/rpc') {
    http_response_code(404);
    exit;
}

// Who is calling? Every request has to prove it again.
$client = CLIENTS[$_SERVER['HTTP_AUTHORIZATION'] ?? ''] ?? null;
if ($client === null) {
    http_response_code(401);
    header('WWW-Authenticate: Bearer');
    exit;
}

// One file holds all tasks and stays locked until the answer is ready.
$file = fopen('/tmp/a2a-tasks.json', 'c+');
flock($file, LOCK_EX);
$store = json_decode(stream_get_contents($file), true) ?? [];

// Each client has a drawer of its own. A foreign task is not in it.
$store[$client] ??= ['tasks' => [], 'seen' => [], 'bookings' => 0];
$mine = &$store[$client];

$call = json_decode(file_get_contents('php://input', length: 65536), true);
$params = $call['params'] ?? [];
$answer = ['jsonrpc' => '2.0', 'id' => $call['id'] ?? null];
try {
    if (!is_array($call)) {
        throw new DomainException('Invalid JSON payload', -32700);
    }
    // No version means 0.3, and this agent speaks only 1.0.
    if (!preg_match('/^1\.0\b/', $_SERVER['HTTP_A2A_VERSION'] ?? '')) {
        throw new DomainException('This agent speaks A2A 1.0', -32009);
    }
    $answer['result'] = match ($call['method'] ?? null) {
        'SendMessage' => ['task' => receive($params['message'] ?? [], $mine)],
        'GetTask' => findTask($params['id'] ?? '', $mine),
        'SendStreamingMessage', 'SubscribeToTask' =>
            throw new DomainException('This agent does not stream', -32004),
        default => throw new DomainException('Method not found', -32601),
    };
} catch (DomainException $e) {
    $answer['error'] = ['code' => $e->getCode(), 'message' => $e->getMessage()];
} catch (TypeError) {
    $answer['error'] = ['code' => -32602, 'message' => 'Invalid parameters'];
}
ftruncate($file, 0);
rewind($file);
fwrite($file, json_encode($store));

header('Content-Type: application/json');
echo json_encode($answer);

function receive(array $message, array &$mine): array
{
    $text = textOf($message);

    // The same message again gets the same task. Nothing is booked twice.
    $messageId = $message['messageId'];
    if (isset($mine['seen'][$messageId])) {
        return findTask($mine['seen'][$messageId], $mine);
    }

    if (isset($message['taskId'])) {
        $task = findTask($message['taskId'], $mine);
        // A task of this partner waits for an answer or is final.
        if ($task['status']['state'] !== 'TASK_STATE_INPUT_REQUIRED') {
            throw new DomainException('Task is final, start a new one', -32004);
        }
        $context = $message['contextId'] ?? $task['contextId'];
        if ($context !== $task['contextId']) {
            throw new DomainException('contextId is not of this task', -32602);
        }
    } else {
        $task = newTask($message['contextId'] ?? newId('ctx'));
    }

    // A question waits for the client, a result ends the task.
    $decision = decide($text, $mine);
    if (is_string($decision)) {
        $task['status'] = [
            'state' => 'TASK_STATE_INPUT_REQUIRED',
            'message' => [
                'messageId' => newId('msg'),
                'contextId' => $task['contextId'],
                'taskId' => $task['id'],
                'role' => 'ROLE_AGENT',
                'parts' => [['text' => $decision]],
            ],
        ];
    } else {
        $task['status'] = ['state' => 'TASK_STATE_COMPLETED'];
        $task['artifacts'] = [
            ['artifactId' => 'booking', 'parts' => [['data' => $decision]]],
        ];
    }
    $mine['tasks'][$task['id']] = $task;
    $mine['seen'][$messageId] = $task['id'];

    return $task;
}

// Stands in for the partner's model, tools and rules.
// Without a date it asks back, with a date it books that day.
function decide(string $text, array &$mine): string|array
{
    return preg_match('/\d{4}-\d\d-\d\d/', $text, $day)
        ? ['booking' => 'B-' . ++$mine['bookings'], 'day' => $day[0]]
        : 'Which day suits the customer?';
}

function findTask(string $id, array $mine): array
{
    return $mine['tasks'][$id]
        ?? throw new DomainException('Task not found', -32001);
}

function newTask(string $contextId): array
{
    return ['id' => newId('task'), 'contextId' => $contextId];
}

function newId(string $kind): string
{
    return $kind . '-' . bin2hex(random_bytes(8));
}

function textOf(array $message): string
{
    $parts = $message['parts'] ?? [];
    $texts = array_filter(array_column($parts, 'text'), is_string(...));
    if (count($texts) < count($parts)) {
        throw new DomainException('Only text parts are accepted', -32005);
    }
    if ($texts === [] || !is_string($message['messageId'] ?? null)) {
        throw new DomainException('messageId and a text are required', -32602);
    }

    return implode("\n", $texts);
}
