<?php
declare(strict_types=1);
const WINDOW = 8_000;      // small, so that the limit is easy to reach
const TRIM_TO = 6_000;     // trim down to here, so that it happens rarely
const ANSWER_ROOM = 1_000; // sent to the API as the maximum output

// Rough estimate: four bytes per token. The real count comes from the provider.
function tokens(string $text): int
{
    return (int) ceil(strlen($text) / 4);
}

// What a talkative order tool returns: the order and each scan of the parcel.
function orderResult(int $number): string
{
    $scan = '2026-12-20T08:15Z Leipzig hub: parcel sorted and sent onwards';
    $order = ['id' => "A-$number", 'status' => 'shipped'];
    return json_encode($order + ['scans' => array_fill(0, 47, $scan)]);
}

function sizes(array $fixed, array $history): array
{
    $sizes = array_map(tokens(...), $fixed);
    $sizes += ['conversation' => 0, 'tool results' => 0];
    foreach ($history as [$role, $text]) {
        $part = $role === 'tool' ? 'tool results' : 'conversation';
        $sizes[$part] += tokens($text);
    }
    return $sizes + ['room for the answer' => ANSWER_ROOM];
}

function show(string $title, array $sizes): void
{
    printf("%s: %d of %d tokens\n", $title, array_sum($sizes), WINDOW);
    foreach ($sizes as $part => $size) {
        printf("  %-20s %5d %6.1f%%\n", $part, $size, 100 * $size / WINDOW);
    }
}

$fixed = [ // filler text of a plausible length
    'tool definitions' => str_repeat('get_order(id): status and scans. ', 85),
    'instructions' => str_repeat('Be brief. Ask for the order id. ', 75),
    'return policy' => str_repeat('Goods come back within 30 days. ', 188),
];
$history = [];
foreach (range(1037, 1042) as $n) {
    $history[] = ['assistant', str_repeat('Which order is it about? ', 12)];
    $history[] = ['user', "Where is A-$n? " . str_repeat('It is late. ', 24)];
    $history[] = ['tool', orderResult($n)];
}
show('Before', sizes($fixed, $history));

// The oldest results go first; the newest one answers the question and stays.
$old = array_slice(array_keys(array_column($history, 0), 'tool'), 0, -1);
$goal = array_sum(sizes($fixed, $history)) > WINDOW ? TRIM_TO : WINDOW;
while ($old && array_sum(sizes($fixed, $history)) > $goal) {
    $history[array_shift($old)][1] = '[result removed, call get_order again]';
}
show('After', sizes($fixed, $history));
