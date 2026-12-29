<?php
declare(strict_types=1);
// php agent.php <run> <key|no-key> [step to die in]
[, $run, $mode, $dieIn] = $argv + [3 => 0];

// The log: one line for every finished step of this run, in order.
$log = fopen("/tmp/$run.log", 'a+');
// One process per run. The lock goes when its process dies.
flock($log, LOCK_EX | LOCK_NB) || exit("another process has $run\n");
rewind($log);
$done = [];
while (str_ends_with($line = (string) fgets($log), "\n")) {
    $done[] = $line;
}
ftruncate($log, strlen(implode($done))); // a torn last line is no step

// Takes the result of a step from the log, or does the step and logs it.
$step = function (int $n, string $who, callable $work)
        use ($run, $log, $done, $dieIn): mixed {
    if ($n <= count($done)) {
        echo 'read  ', $done[$n - 1];
        return json_decode($done[$n - 1], true)[$who];
    }
    $result = $work("$run/$n"); // the key: the same in every process
    if ($n === (int) $dieIn) {
        posix_kill(getmypid(), 9); // the work is done, its line is missing
    }
    $line = json_encode(['step' => $n, $who => $result]) . "\n";
    // On the disk before the next step starts, or no next step.
    fwrite($log, $line) === strlen($line) && fsync($log) || exit(1);
    echo 'wrote ', $line;
    return $result;
};

// Stand-in for the payment service: its own books, and it knows its keys.
function refund(string $order, ?string $key): string
{
    $file = '/tmp/refunds.log';
    $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : [];
    foreach ($lines as $line) {
        [$id, $oldKey, $oldOrder] = explode(' ', $line);
        if ($oldKey === $key) {
            $oldOrder === $order || throw new LogicException("wrong $key");
            echo "      payment service: knows $key, still $id\n";
            return $id;
        }
    }
    $id = 'R-' . (count($lines) + 1);
    file_put_contents($file, "$id " . ($key ?? '-') . " $order\n", FILE_APPEND);
    echo "      payment service: pays $id, 12.00 EUR for $order\n";
    return $id;
}

// Stand-in for the model: its next call follows from the results so far.
$model = fn(array $seen): array => match (count($seen)) {
    0 => ['get_order', 'A-1043'],
    1 => ['refund_order', 'A-1043'],
    2 => ['send_message', 'A-1043'],
    default => ['done', ''],
};
$tools = [
    'get_order' => fn(string $order, string $key) => 'paid, 12.00 EUR',
    'refund_order' => fn(string $order, string $key)
        => refund($order, $mode === 'key' ? $key : null),
    'send_message' => fn(string $order, string $key) => 'sent',
];

$seen = []; // the results so far: all that the model gets to read
for ($n = 1; ; $n += 2) {
    [$tool, $order] = $step($n, 'model', fn() => $model($seen));
    if ($tool === 'done') {
        break;
    }
    $seen[] = $step($n + 1, 'tool', fn($key) => $tools[$tool]($order, $key));
}
