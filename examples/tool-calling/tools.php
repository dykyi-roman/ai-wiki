<?php

declare(strict_types=1);

$orders = [ // stands in for the order service: customer, status, total
    'A-1042' => ['anna', 'shipped', '59.90 EUR'],
    'A-1043' => ['ben', 'paid', '12.00 EUR'],
];
$customer = 'anna'; // from the login; no tool has an argument for it
$approved = [];     // refunds that staff have allowed

$tools = [
    'get_order' => function (string $id) use (&$orders): string {
        [, $status, $total] = $orders[$id];
        return "Order $id: status $status, total $total.";
    },
    'refund_order' => function (string $id) use (&$orders): string {
        $orders[$id][1] = 'refunded';
        return "Order $id is refunded.";
    },
];

// Says why a call must not run, or null when it may.
$refuse = function (string $tool, array $input) use (
    $tools, &$orders, $customer, &$approved,
): ?string {
    if (!isset($tools[$tool])) { // 1: does the tool exist?
        $names = implode(' or ', array_keys($tools));
        return "There is no tool $tool. Use $names.";
    }
    $id = $input['order_id'] ?? '';
    if (array_keys($input) !== ['order_id'] // 2: do the arguments fit?
        || !is_string($id) || !preg_match('/^A-\d{4}$/D', $id)) {
        return 'Send only order_id, like A-1042. Ask the customer for it.';
    }
    [$owner, $status] = $orders[$id] ?? [null, null];
    if ($owner !== $customer) { // 3: may this customer do it?
        return "This customer has no order $id. Ask for the number again.";
    }
    // 4: has it already run?
    if ($tool === 'refund_order' && $status === 'refunded') {
        return "Order $id is already refunded. Do not refund it again.";
    }
    // 5: does a person have to say yes?
    if ($tool === 'refund_order' && !in_array($id, $approved, true)) {
        return "Not run: staff must approve the refund of $id first.";
    }
    return null;
};

$calls = [ // the stub: calls a model could ask for, written in advance
    ['get_order', ['order_id' => 'A-1042']],
    ['get_order', ['order_id' => 'A-1043']],
    ['get_order', ['customer' => 'ben']],
    ['cancel_order', ['order_id' => 'A-1042']],
    ['refund_order', ['order_id' => 'A-1042']],
    ['refund_order', ['order_id' => 'A-1042']],
    ['refund_order', ['order_id' => 'A-1042']],
];
foreach ($calls as $n => [$tool, $input]) {
    if ($n === 5) {
        $approved[] = 'A-1042';
        echo "--- a member of staff approves the refund of A-1042\n";
    }
    $reason = $refuse($tool, $input);
    $result = [
        'type' => 'tool_result',
        'tool_use_id' => 'toolu_' . $n + 1,
        'is_error' => $reason !== null,
        'content' => $reason ?? $tools[$tool]($input['order_id']),
    ];
    echo "{$result['tool_use_id']} $tool ", json_encode($input), "\n";
    echo $result['is_error'] ? '  error: ' : '  ok: ', $result['content'], "\n";
}
