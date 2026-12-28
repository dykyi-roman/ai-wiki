<?php

// Starts the server the way a host does and prints every line that crosses the pipe.
declare(strict_types=1);

$server = proc_open(
    ['php', __DIR__ . '/server.php'],
    [['pipe', 'r'], ['pipe', 'w'], STDERR],
    $pipes,
);
stream_set_timeout($pipes[1], 10);

// One message is one line on the pipe; here it is indented for reading.
$pretty = static fn (string $line): string => preg_replace_callback(
    '/^ +/m',
    static fn (array $m): string => str_repeat(' ', intdiv(strlen($m[0]), 2)),
    json_encode(json_decode($line), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
);

foreach (file(__DIR__ . '/requests.jsonl', FILE_IGNORE_NEW_LINES) as $request) {
    fwrite($pipes[0], $request . "\n");
    $answer = fgets($pipes[1]);
    if ($answer === false) {
        fwrite(STDERR, "No answer to: {$request}\n");
        exit(1);
    }
    echo ">>> request\n", $pretty($request), "\n";
    echo "<<< answer\n", $pretty($answer), "\n\n";
}

fclose($pipes[0]);
exit(proc_close($server));
