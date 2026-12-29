<?php
// What stands around the harness: an order service and a model.
declare(strict_types=1);

$orders = [
    'A-1042' => ['customer' => 'C-17', 'cents' => 5990,
        'status' => 'shipped', 'note' => ', parcel lost'],
    'A-1043' => ['customer' => 'C-17', 'cents' => 1200, 'status' => 'paid'],
    'A-1061' => ['customer' => 'C-17', 'cents' => 4500, 'status' => 'paid'],
    'A-1062' => ['customer' => 'C-17', 'cents' => 4500, 'status' => 'paid'],
    'A-1070' => ['customer' => 'C-21', 'cents' => 1200, 'status' => 'paid'],
];

function order(mixed $id): ?array
{
    global $orders;
    return is_string($id) ? $orders[$id] ?? null : null;
}

function get_order(string $id): string
{
    $order = order($id);
    return sprintf('%s, %.2f EUR%s', $order['status'],
        $order['cents'] / 100, $order['note'] ?? '');
}

function refund_order(string $id): string
{
    global $orders;
    if ($orders[$id]['status'] === 'refunded') {
        return 'nothing paid, refunded before';
    }
    $orders[$id]['status'] = 'refunded';
    return 'refunded';
}

// The model is a stub: it reads nothing and gives prepared replies in turn.
function stub(array ...$replies): callable
{
    return function (array $context) use (&$replies): array {
        $reply = array_shift($replies) ?? [];
        $plain = fn(mixed $value) => trim(json_encode($value), '"');
        if (isset($reply['tool'])) {
            say('MODEL', "$reply[tool] " . $plain($reply['order_id'] ?? null));
            return $reply;
        }
        say('MODEL', '"' . ($reply['text'] ?? '') . '"');
        say('', 'refunded: ' . $plain($reply['refunded'] ?? null));
        return $reply;
    };
}
