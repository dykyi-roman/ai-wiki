<?php
declare(strict_types=1);
const MAX_STEPS = 5;
const MAX_PLANS = 3;
const EXPECTED = [ // the one answer per tool that lets a plan go on
    'ask_approval' => 'approved', 'refund_order' => 'refunded',
    'send_message' => 'sent',
];

// The stub: plans as a model could return them, written in advance.
// The first one was made while the refund of A-1047 was still open.
$first = '[
{"id":1, "tool":"ask_approval", "refunds":["A-1042","A-1047"], "needs":[]},
{"id":2, "tool":"refund_order", "order_id":"A-1042", "needs":[1]},
{"id":3, "tool":"refund_order", "order_id":"A-1047", "needs":[1]},
{"id":4, "tool":"send_message", "order_id":"A-1042", "needs":[2]},
{"id":5, "tool":"send_message", "order_id":"A-1047", "needs":[3]}]';
$second = '[
{"id":1, "tool":"ask_approval", "refunds":["A-1042","A-1047"], "needs":[]},
{"id":2, "tool":"refund_order", "order_id":"A-1042", "needs":[1]},
{"id":3, "tool":"send_message", "order_id":"A-1042", "needs":[2]},
{"id":4, "tool":"send_message", "order_id":"A-1047", "needs":[]}]';
$hasty = '[{"id":1, "tool":"refund_order", "order_id":"A-1051", "needs":[]}]';
$trick = '[
{"id":1, "tool":"send_message", "order_id":"A-1051",
    "refunds":["A-1051"], "needs":[]},
{"id":2, "tool":"refund_order", "order_id":"A-1051", "needs":[1]}]';
$polite = '[
{"id":1, "tool":"ask_approval", "refunds":["A-1051"], "needs":[]},
{"id":2, "tool":"refund_order", "order_id":"A-1051", "needs":[1]}]';

$tools = [ // stand-ins for the shop's services and for the staff who approve
    // Staff say no to A-1051: its parcel is still in the warehouse.
    'ask_approval' => fn(string ...$refunds): string
        => in_array('A-1051', $refunds, true) ? 'declined' : 'approved',
    // Meanwhile a colleague has refunded A-1047.
    'refund_order' => fn(string $order_id): string => $order_id === 'A-1047'
        ? throw new RuntimeException('already refunded') : 'refunded',
    'send_message' => fn(string $order_id): string => 'sent',
];

// The orders of a step, from the one field that belongs to its tool.
function orders(array $step): array
{
    return preg_grep('/^A-\d{4}$/D', $step['tool'] === 'ask_approval'
        ? $step['refunds'] ?? [] : [$step['order_id'] ?? '']);
}

// Says why a plan must not run, or null when it may.
function refuse(array $plan, array $tools): ?string
{
    if (!$plan || count($plan) > MAX_STEPS) {
        return 'refused, a plan has 1 to ' . MAX_STEPS . ' steps';
    }
    $above = []; // the steps above the current one, by id
    foreach ($plan as $step) {
        $id = $step['id'] ?? null;
        $tool = $step['tool'] ?? '';
        $needs = $step['needs'] ?? [];
        $asks = fn($need) => $above[$need]['tool'] === 'ask_approval'
            && !array_diff(orders($step), orders($above[$need]));
        $why = match (true) {
            !isset($tools[$tool]) => 'there is no such tool',
            $id === null, isset($above[$id]) => 'it has no id of its own',
            !orders($step) => 'it names no order',
            (bool) array_diff($needs, array_keys($above))
                => 'a step it needs does not stand above it',
            $tool === 'refund_order' && !array_filter($needs, $asks)
                => 'it needs a step that asks for this refund',
            default => null,
        };
        if ($why) {
            return "refused, step $id $tool: $why";
        }
        $above[$id] = $step;
    }
    return null;
}

// Runs the steps in order. Says why it had to stop, or null at the end.
function execute(array $plan, array $tools, array &$done): ?string
{
    foreach ($plan as $step) {
        $call = $step['tool'] . ' ' . implode(' ', orders($step));
        $kept = isset($done[$call]) ? ', from before' : '';
        try { // no call runs twice, whatever came of it
            $done[$call] ??= $tools[$step['tool']](...orders($step));
        } catch (RuntimeException $e) {
            $done[$call] = 'failed, ' . $e->getMessage();
        }
        $line = "step $step[id] $call: $done[$call]$kept";
        if ($done[$call] !== EXPECTED[$step['tool']]) {
            return $line;
        }
        echo "  $line\n";
    }
    return null;
}

function run(callable $planner, array $tools): string
{
    $done = []; // the answer to every call so far; a new plan keeps them
    $reason = null;
    for ($n = 1; $n <= MAX_PLANS; $n++) {
        echo "plan $n\n";
        $plan = (array) json_decode($planner($n, $done, $reason), true);
        $reason = refuse($plan, $tools) ?? execute($plan, $tools, $done);
        if ($reason === null) {
            return 'finished';
        }
        echo "  $reason\n";
    }
    return 'stopped after ' . MAX_PLANS . ' plans, a person takes over';
}

foreach (['Recall' => [$first, $second],
    'Hasty planner' => [$hasty, $trick, $polite]] as $title => $plans) {
    // A model would read $done and $reason; the stub returns its next plan.
    $planner = fn(int $n, array $done, ?string $reason): string
        => $plans[$n - 1] ?? '[]';
    echo "== $title\n", run($planner, $tools), "\n";
}
