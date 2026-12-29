<?php

// Plays the editor: starts an agent, sends one prompt and prints every message.
// php editor.php allow|reject <command that starts the agent>
declare(strict_types=1);

$choice = $argv[1];
$command = array_slice($argv, 2);

$shop = sys_get_temp_dir() . '/shop';
is_dir($shop) || mkdir($shop);
file_put_contents("$shop/refund.php", "<?php\n\nreturn \$days > 14 ? 'too late' : 'refund';\n");

$agent = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);

// One message is one line on the pipe. For reading it is broken up here,
// two spaces for each level, and short objects stay on one line.
$show = static function (string $direction, string $line): void {
    $json = json_encode(json_decode($line), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $json = preg_replace_callback('/^ +/m', fn ($m) => substr($m[0], strlen($m[0]) >> 1), $json);
    $json = preg_replace_callback('/([[{])\n +([^][{}]+)\n *([]}])/', static function (array $m): string {
        $short = $m[1] . preg_replace('/\n */', ' ', $m[2]) . $m[3];
        return strlen($short) < 78 ? $short : $m[0];
    }, $json);
    echo "{$direction}\n{$json}\n\n";
};
$send = static function (array $message) use ($pipes, $show): void {
    $line = json_encode(['jsonrpc' => '2.0'] + $message, JSON_UNESCAPED_SLASHES);
    $show('editor -> agent', $line);
    fwrite($pipes[0], $line . "\n");
};
// Reads until request $id is answered. On the way it answers for the user.
$wait = static function (int $id) use ($pipes, $show, $send, $choice): array {
    while (($line = fgets($pipes[1])) !== false) {
        $show('agent -> editor', $line);
        $message = json_decode($line, true);
        if (($message['method'] ?? '') === 'session/request_permission') {
            $option = array_find($message['params']['options'], fn ($o) => $o['kind'] === "{$choice}_once");
            $send(['id' => $message['id'], 'result' => [
                'outcome' => ['outcome' => 'selected', 'optionId' => $option['optionId']],
            ]]);
        } elseif (($message['id'] ?? null) === $id) {
            return $message['result'];
        }
    }
    exit("The agent has stopped.\n");
};

$send(['id' => 0, 'method' => 'initialize', 'params' => [
    'protocolVersion' => 1,
    'clientCapabilities' => (object) [],
    'clientInfo' => ['name' => 'shop-editor', 'version' => '1.0.0'],
]]);
$wait(0);
$send(['id' => 1, 'method' => 'session/new', 'params' => ['cwd' => $shop, 'mcpServers' => []]]);
$session = $wait(1)['sessionId'];
$send(['id' => 2, 'method' => 'session/prompt', 'params' => [
    'sessionId' => $session,
    'prompt' => [['type' => 'text', 'text' => 'Customers now have 30 days to ask for a refund']],
]]);
$wait(2);

fclose($pipes[0]);
proc_close($agent);
echo "refund.php afterwards\n", file_get_contents("$shop/refund.php"), "\n";
