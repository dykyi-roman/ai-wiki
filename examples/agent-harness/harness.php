<?php
// A small agent harness: everything around the model, one function per part.
declare(strict_types=1);
require __DIR__ . '/stand-ins.php'; // the order service and the stub model

const LOG = '/tmp/run.log';
const RULES = ['Above 50 EUR a member of staff decides.']; // text for the model
const TOOLS = ['get_order', 'refund_order']; // the model hears of no others
const MAX_TURNS = 6; // the loop ends, whatever the model wants
const ALONE = 5000;  // cents that the assistant may refund without staff

// The loop. Every reply of the model passes through the other parts.
function run(callable $model, string $customer, string $message): string
{
    $talk = [$message];
    $log = [];
    for ($turn = 1; $turn <= MAX_TURNS; $turn++) {
        $reply = $model(context($talk));
        if (isset($reply['tool'])) {
            $may = permission($reply, $customer);
            $result = $may === 'yes' ? tool($reply) : $may;
            $log[] = save($reply, $result);
        } elseif (($result = check($reply, $log)) === 'ok') {
            return $reply['text'];
        }
        array_push($talk, $reply, $result);
    }
    save(['tool' => 'run'], "waits for staff: $customer asks: $message");
    return 'A member of staff takes over.';
}

// Permission check: code decides before a tool runs. No rule, no run.
// say() prints a line of the trace and returns its text.
function permission(array $call, string $customer): string
{
    $order = order($call['order_id'] ?? null);
    return say('permission', match (true) {
        ($order['customer'] ?? null) !== $customer => 'no: no such order',
        $call['tool'] === 'get_order' => 'yes',
        $call['tool'] === 'refund_order' => $order['cents'] <= ALONE
            ? 'yes' : 'waits for staff: above 50.00 EUR',
        default => 'no: no rule for this tool',
    });
}

// Check: the answer has to name each refund in the log and no other.
function check(array $answer, array $log): string
{
    $text = $answer['text'] ?? null;
    $claimed = $answer['refunded'] ?? null;
    $refunds = array_filter($log, fn($line) => $line[2] === 'refunded');
    $paid = array_column($refunds, 1); // the order numbers
    return say('check', match (true) {
        !is_string($text) || trim($text) === '' => 'no: the text is missing',
        !is_array($claimed) => 'no: the list of refunds is missing',
        count($claimed) !== count($paid) || array_diff($paid, $claimed)
            => 'no: refunds in the log: ' . json_encode($paid),
        default => 'ok',
    });
}

// Context: all that the model gets to read, put together anew for each turn.
function context(array $talk): array
{
    say('context', count(RULES) . ' rule, ' . count(TOOLS) . ' tools, '
        . count($talk) . (count($talk) === 1 ? ' message' : ' messages'));
    return ['rules' => RULES, 'tools' => TOOLS, 'messages' => $talk];
}

// Tools: reached after a yes and not before.
function tool(array $call): string
{
    return say('tool', match ($call['tool']) {
        'get_order' => get_order($call['order_id']),
        'refund_order' => refund_order($call['order_id']),
    });
}

// State: a line on the disk for each call, whether it ran or not.
function save(array $call, string $result): array
{
    $line = [$call['tool'], $call['order_id'] ?? null, $result];
    file_put_contents(LOG, json_encode($line) . "\n", FILE_APPEND)
        ?: throw new RuntimeException('no log, no next turn');
    say('state', 'saved as line ' . count(file(LOG)));
    return $line;
}

// Prints a line of the trace and hands the text on.
function say(string $part, string $text): string
{
    printf("%-11s %s\n", $part, $text);
    return $text;
}
