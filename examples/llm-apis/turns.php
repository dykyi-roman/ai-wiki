<?php
declare(strict_types=1);
// The second question to OpenAI, twice: with the history, then with the id.
// Prints the two bodies; nothing is sent.

require __DIR__ . '/requests.php';

$request = askOpenAI('Where is my order A-1042?');
$first = send($request, 'openai');
$body = $request[2];
$next = ['role' => 'user', 'content' => 'Can I still return it?'];

$turns = [
    // every item of the first answer goes back as it came
    'the history' => ['store' => false,
        'input' => [...$body['input'], ...$first['output'], $next]],
    'the id' => ['input' => [$next], 'previous_response_id' => $first['id']],
];
foreach ($turns as $what => $changes) {
    $json = json_encode(array_replace($body, $changes), JSON_PRETTY_PRINT);
    echo "# Second turn with $what\n", str_replace('    ', '  ', $json), "\n";
}
