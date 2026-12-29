<?php

declare(strict_types=1);

// The shop: plays the support agent and prints the exchange with server.php.

// Each token is kept with the one address it was issued for.
const TOKENS = ['http://agent.shipping.example/rpc' => 'token-of-the-shop'];

$home = 'http://agent.shipping.example';
$card = json_decode(file_get_contents("$home/.well-known/agent-card.json"), true);

$interface = array_find($card['supportedInterfaces'], fn (array $i): bool =>
    $i['protocolBinding'] === 'JSONRPC' && $i['protocolVersion'] === '1.0')
    ?? exit("This agent offers no JSON-RPC for A2A 1.0.\n");
$url = $interface['url'];

// The address decides which token goes out, never a name in the card.
$token = TOKENS[$url] ?? exit("There is no token for $url.\n");

$shop = ['Authorization' => "Bearer $token", 'A2A-Version' => '1.0'];
$florist = ['Authorization' => 'Bearer token-of-the-florist', 'A2A-Version' => '1.0'];

echo "=== 1. The support agent hands the work over\n\n";
$first = message('Nobody was at home for A-1042. Please come again.');
$result = call($url, $shop, 'SendMessage', ['message' => $first], true)['result'];
echo 'next: ', nextStep($result), "\n\n";

echo "=== 2. The customer has named a day\n\n";
$second = message('2026-12-30, please.', $result['task']);
$result = call($url, $shop, 'SendMessage', ['message' => $second], true)['result'];
echo 'next: ', nextStep($result), "\n\n";

echo "=== 3. Cases at the edge\n\n";
$change = message('Better 2026-12-31.', $result['task']);
$get = ['id' => $result['task']['id']];
$cases = [
    ['first message again', $shop, 'SendMessage', ['message' => $first]],
    ['date again', $shop, 'SendMessage', ['message' => $second]],
    ['another date for this task', $shop, 'SendMessage', ['message' => $change]],
    ['GetTask by the florist', $florist, 'GetTask', $get],
    ['GetTask for an unknown id', $shop, 'GetTask', ['id' => 'task-0']],
    ['no A2A-Version', ['A2A-Version' => ''] + $shop, 'GetTask', $get],
    ['no token', ['Authorization' => ''] + $shop, 'GetTask', $get],
];
foreach ($cases as [$case, $headers, $method, $params]) {
    $answer = call($url, $headers, $method, $params);
    printf("%-29s%s\n", $case, match (true) {
        isset($answer['error']) => implode(' ', $answer['error']),
        ($answer['result'] ?? null) === $result => 'the same task, booking '
            . $result['task']['artifacts'][0]['parts'][0]['data']['booking'],
        default => 'HTTP ' . $answer['http'],
    });
}

function message(string $text, ?array $task = null): array
{
    return [
        'messageId' => 'msg-' . bin2hex(random_bytes(8)),
        ...($task ? ['taskId' => $task['id'], 'contextId' => $task['contextId']] : []),
        'role' => 'ROLE_USER',
        'parts' => [['text' => $text]],
    ];
}

// Every state needs an answer, also those that this partner never sends.
function nextStep(array $result): string
{
    return match ($result['task']['status']['state'] ?? null) {
        null => 'read the message, there is no task to follow',
        'TASK_STATE_SUBMITTED', 'TASK_STATE_WORKING' => 'ask later with GetTask',
        'TASK_STATE_INPUT_REQUIRED' => 'ask the customer',
        'TASK_STATE_AUTH_REQUIRED' => 'ask a person, then ask later with GetTask',
        'TASK_STATE_COMPLETED' => 'tell the customer',
        default => 'hand the case to a person',
    };
}

function call(
    string $url, array $headers, string $method, array $params, bool $show = false,
): array {
    static $id = 0;
    $request = ['jsonrpc' => '2.0', 'id' => ++$id, 'method' => $method, 'params' => $params];
    $lines = ['Content-Type: application/json'];
    foreach (array_filter($headers) as $name => $value) {
        $lines[] = "$name: $value";
    }
    $body = file_get_contents($url, false, stream_context_create(['http' => [
        'method' => 'POST', 'header' => $lines, 'content' => json_encode($request),
        'ignore_errors' => true, 'timeout' => 10,
    ]]));
    $http = explode(' ', http_get_last_response_headers()[0])[1];
    $answer = json_decode($body, true) ?? [];
    if ($show) {
        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        echo "POST $path HTTP/1.1\nHost: $host\n";
        echo preg_replace('/Bearer .*/', 'Bearer ...', implode("\n", $lines)), "\n\n";
        echo pretty($request), "\n\nHTTP $http\n", pretty($answer), "\n\n";
    }

    return $answer + ['http' => $http];
}

// Two spaces for a level; a list with one text stays on one line.
function pretty(array $json): string
{
    $text = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $text = str_replace('    ', '  ', $text);

    return preg_replace('/\[\s+\{\s+("text": ".*")\s+\}\s+\]/', '[{$1}]', $text);
}
