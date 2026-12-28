<?php
declare(strict_types=1);
const MAX_TURNS = 5; // one turn: one answer of the model and its tool calls

function callTool(string $name, array $input): string
{
    $order = ['order_id' => $input['order_id']];
    return json_encode($order + match ($name) {
        'get_order' => ['status' => 'shipped', 'total' => '59.90 EUR'],
        'track_parcel' => ['at' => 'Leipzig hub', 'due' => '2026-12-29'],
    });
}

function run(callable $model, string $question): array
{
    $messages = [['role' => 'user', 'content' => $question]];
    $before = []; // the calls of the previous turn
    for ($turn = 1; $turn <= MAX_TURNS; $turn++) {
        printf("turn %d, messages sent: %d\n", $turn, count($messages));
        $answer = $model($messages);
        $blocks = $answer['content'];
        $messages[] = ['role' => 'assistant', 'content' => $blocks];
        array_map(show(...), $blocks);
        if ($answer['stop_reason'] !== 'tool_use') {
            return [$answer['stop_reason'], $messages];
        }
        $results = $now = [];
        foreach ($blocks as $block) {
            if ($block['type'] !== 'tool_use') {
                continue;
            }
            $now[] = $call = [$block['name'], $block['input']];
            $again = in_array($call, $before, true);
            $text = $again ? 'Not run, same call as before. Use its result.'
                : callTool(...$call);
            $results[] = $result = ['type' => 'tool_result', 'content' => $text,
                'tool_use_id' => $block['id'], 'is_error' => $again];
            show($result);
        }
        $messages[] = ['role' => 'user', 'content' => $results];
        $before = $now;
    }
    return ['turn_limit', $messages];
}

function show(array $block): void
{
    printf("  %-12s %s\n", ...match ($block['type']) {
        'thinking' => ['reasoning', $block['thinking']],
        'text' => ['answer', $block['text']],
        'tool_use' => ['action', "$block[name] {$block['input']['order_id']}"],
        'tool_result' => ['observation', $block['content']],
    });
}

// The stub. Its answers are written in advance, in the form of the Claude API.
function ask(string $thought, string $tool, int $n): array
{
    return ['stop_reason' => 'tool_use', 'content' => [
        ['type' => 'thinking', 'thinking' => $thought],
        ['type' => 'tool_use', 'id' => "id_$n", 'name' => $tool,
            'input' => ['order_id' => 'A-1042']],
    ]];
}
$reply = 'Your parcel is at the Leipzig hub and due on December 29.';
$recorded = [
    ask('Has it left the shop?', 'get_order', 1),
    ask('It is shipped. Where is the parcel?', 'track_parcel', 2),
    ['stop_reason' => 'end_turn',
        'content' => [['type' => 'text', 'text' => $reply]]],
];
$good = fn(array $m) => $recorded[intdiv(count($m), 2)];
$stuck = fn(array $m) => ask('Has it left the shop?', 'get_order', count($m));

foreach (['Good' => $good, 'Stuck' => $stuck] as $title => $model) {
    echo "== $title run\n";
    [$why] = run($model, 'Order A-1042 has not arrived. Where is it?');
    echo "stopped: $why\n", $why === 'end_turn' ? '' : "ask a person\n";
}
