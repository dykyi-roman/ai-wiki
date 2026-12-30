<?php

declare(strict_types=1);

const LIMIT = 5000; // cents: what the assistant may refund alone

// Stands in for the order database.
$orders = [
    'A-1042' => ['status' => 'shipped', 'cents' => 5990],
    'A-1043' => ['status' => 'paid', 'cents' => 1200],
    'A-1047' => ['status' => 'refunded', 'cents' => 5990],
];

$order = $orders[$argv[1] ?? ''] ?? null;
if ($order === null || $argc !== 2) {
    fwrite(STDERR, "Give one known order id, like A-1042.\n");
    exit(1);
}
['status' => $status, 'cents' => $cents] = $order;
printf("%s %s %.2f EUR\n", $argv[1], $status, $cents / 100);

// A status that nobody has thought of goes to a person as well.
echo match (true) {
    $status === 'refunded' => 'refused: refunded before',
    $cents > LIMIT => 'ask: above 50.00 EUR',
    in_array($status, ['paid', 'packed', 'shipped'], true) => 'allowed',
    default => 'ask: unknown status',
}, "\n";
