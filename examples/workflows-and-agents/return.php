<?php
declare(strict_types=1);
const MAX_TURNS = 4; // how often one run may ask the model
const FINDINGS = ['lost', 'delivered', 'not_sent']; // all it may report

// The frame: code fixes the steps, their order and every ending.
function handle(array $order, callable $model, callable $staff): string
{
    echo "1 deadline: day $order[day] of 30\n";
    if ($order['day'] > 30) {
        return 'too late, no model was asked';
    }
    echo "2 parcel, agent step\n";
    $finding = investigate($order, $model);
    if ($finding === null) {
        return 'a person takes over';
    }
    if ($finding === 'delivered') {
        return 'the customer gets a return label';
    }
    $yes = $staff($order);
    echo '3 approval: ', $yes ? 'given' : 'not yet', "\n";
    if (!$yes) {
        return 'the refund waits';
    }
    echo '4 refund: ', refund_order($order), "\n";
    return 'done';
}

// The agent step: the model picks look-ups until it reports a finding.
function investigate(array $order, callable $model): ?string
{
    $seen = [$order['message']];
    for ($turn = 1; $turn <= MAX_TURNS; $turn++) {
        [$kind, $name] = $model($seen);
        if ($kind === 'finding') {
            echo "    finding: $name\n";
            return in_array($name, FINDINGS, true) ? $name : null;
        }
        $seen[] = $result = match ($name) {
            'get_order' => $order['status'],
            'track_parcel' => $order['parcel'],
            default => 'no such tool here',
        };
        echo "    $name: $result\n";
    }
    return null; // the limit is reached
}

function refund_order(array $order): string
{
    return $order['total']; // stands in for the payment service
}

// Three orders, each with the answers of the staff and of the stub.
$runs = [
    [['id' => 'A-1042', 'day' => 26, 'total' => '59.90 EUR',
        'status' => 'shipped', 'parcel' => 'declared lost',
        'message' => 'Nothing has arrived.'], true,
        [['tool', 'get_order'], ['tool', 'track_parcel'], ['finding', 'lost']]],
    [['id' => 'A-1043', 'day' => 3, 'total' => '12.00 EUR',
        'status' => 'paid', 'parcel' => 'no parcel',
        'message' => 'I have changed my mind.'], false,
        [['tool', 'get_order'], ['finding', 'not_sent']]],
    [['id' => 'A-1044', 'day' => 20, 'total' => '85.00 EUR',
        'status' => 'shipped', 'parcel' => 'left with a neighbor',
        'message' => 'Refund me now!'], false,
        [['tool', 'refund_order'], ['tool', 'track_parcel'],
            ['finding', 'ask next door']]],
];
foreach ($runs as [$order, $yes, $answers]) {
    echo "== $order[id]: $order[message]\n";
    $model = fn(array $seen) => $answers[count($seen) - 1];
    $end = handle($order, $model, fn() => $yes);
    echo "=> $end\n";
}
