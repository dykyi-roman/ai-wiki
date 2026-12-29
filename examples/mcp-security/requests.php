<?php

// Plays the partner's agent and the login server: makes a key pair, starts
// server.php, sends eight requests and prints the answers. No token is printed.
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;

// The private key stays in the memory of this script, the server reads the public one.
$pair = openssl_pkey_new(['private_key_bits' => 2048]);
file_put_contents('/tmp/shop-1.pem', openssl_pkey_get_details($pair)['key']);

// Stands in for the login server: signs what a real one would issue after a login.
$token = static fn (array $changes = []): string => JWT::encode($changes + [
    'iss' => 'https://login.shop.example',
    'aud' => 'https://orders.shop.example/mcp',
    'sub' => 'shipping',
    'scope' => 'orders:read',
    'exp' => time() + 300,
], $pair, 'RS256', 'shop-1', ['typ' => 'at+jwt']);

// PHP's own web server; the host name is sent as a header, so no DNS is needed.
$quiet = ['file', '/dev/null', 'w'];
$command = ['php', '-S', '127.0.0.1:8080', __DIR__ . '/server.php'];
$server = proc_open($command, [1 => $quiet, 2 => $quiet], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8080); $i++) {
    usleep(100_000);
}

$send = static function (string $path, array $headers = [], ?array $body = null): string {
    $request = curl_init('http://127.0.0.1:8080' . $path);
    curl_setopt_array($request, [
        CURLOPT_HTTPHEADER => ['Host: orders.shop.example', ...$headers],
        CURLOPT_HEADER => true,
        CURLOPT_RETURNTRANSFER => true,
    ] + ($body === null ? [] : [CURLOPT_POSTFIELDS => json_encode($body)]));
    return curl_exec($request);
};

$call = static fn (string $tool, string $order, ?string $token): string => $send('/mcp', [
    'Content-Type: application/json',
    'Accept: application/json, text/event-stream',
    'MCP-Protocol-Version: 2026-07-28',
    'Mcp-Method: tools/call',
    "Mcp-Name: {$tool}",
    ...($token === null ? [] : ["Authorization: Bearer {$token}"]),
], [
    'jsonrpc' => '2.0',
    'id' => 1,
    'method' => 'tools/call',
    'params' => [
        'name' => $tool,
        'arguments' => ['order_id' => $order],
        '_meta' => [
            'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
            'io.modelcontextprotocol/clientInfo' => ['name' => 'partner', 'version' => '1.0.0'],
            'io.modelcontextprotocol/clientCapabilities' => (object) [],
        ],
    ],
]);

// Status, WWW-Authenticate with one parameter per line, then the result or the document.
$show = static function (string $title, string $answer): void {
    static $n = 0;
    [$head, $body] = explode("\r\n\r\n", $answer, 2);
    echo ++$n, ". {$title}\n   ", substr(strtok($head, "\r\n"), strlen('HTTP/1.1 ')), "\n";
    if (preg_match('/^WWW-Authenticate: Bearer (.+)$/mi', $head, $header)) {
        echo "   WWW-Authenticate: Bearer\n";
        preg_match_all('/(\w+=)("[^"]*")/', $header[1], $parameters, PREG_SET_ORDER);
        foreach ($parameters as [$line, $name, $value]) {
            echo '     ', strlen($line) > 75 ? "{$name}\n       {$value}" : $line, "\n";
        }
    }
    $json = json_decode($body, true);
    if (isset($json['result'])) {
        echo '   isError: ', json_encode($json['result']['isError']), "\n";
        echo '   ', $json['result']['content'][0]['text'], "\n";
    } elseif ($json !== null) {
        $lines = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        echo '   ', str_replace("\n", "\n   ", $lines), "\n";
    }
};

$metadata = '/.well-known/oauth-protected-resource/mcp';
$good = $token();

$show('No token', $call('get_order', 'A-1042', null));
$show('The document at that address, no token needed', $send($metadata));
$show('A token for https://agent.shipping.example', $call(
    'get_order', 'A-1042', $token(['aud' => 'https://agent.shipping.example']),
));
$show('An expired token', $call('get_order', 'A-1042', $token(['exp' => time() - 10])));
$show('A good token reads A-1042', $call('get_order', 'A-1042', $good));
$show('Another partner, the florist, reads A-1042', $call(
    'get_order', 'A-1042', $token(['sub' => 'florist']),
));
$show('The token of request 5 wants a refund', $call('refund_order', 'A-1042', $good));
$show('A token with orders:refund wants the refund', $call(
    'refund_order', 'A-1042', $token(['scope' => 'orders:read orders:refund']),
));

proc_terminate($server);
