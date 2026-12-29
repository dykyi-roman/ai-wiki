<?php
declare(strict_types=1);
const MAX_CALLS = 8;    // model calls in one run, all agents together
const MAX_HANDOFFS = 2; // how often the conversation may move in one run
// What the tools answer. None pays or ships: above 50 EUR staff decide.
const TOOLS = ['track_parcel' => 'lost', 'ask_staff' => 'question stored'];

// Lets an agent work until there is an answer, and says who gave it.
// $used counts for the whole run, delegated work included.
function work(array $agents, string $name, array $seen, array &$used): array
{
    while (++$used['calls'] <= MAX_CALLS) {
        [$step, $text] = $agents[$name]($seen);
        [$kind, $target] = explode(' ', "$step ");
        $words = count(explode(' ', implode(' ', $seen)));
        $line = sprintf('  %-7s reads %2d words, ', $name, $words);
        echo mb_strimwidth($line . rtrim("$step: $text", ': '), 0, 78, '...');
        echo "\n";
        if ($kind === 'answer') {
            return [$name, $text];
        }
        if ($kind === 'handoff') { // the next agent reads all of $seen
            if (++$used['handoffs'] > MAX_HANDOFFS) {
                throw new RuntimeException('too many handoffs');
            }
            $name = $target;
            continue;
        }
        // Delegation: the brief goes in, the answer comes back, nothing else.
        $result = $kind === 'delegate'
            ? work($agents, $target, [$text], $used)[1] : TOOLS[$target];
        $seen[] = "$target: $result";
    }
    throw new RuntimeException('too many model calls');
}

function start(array $agents, string $message): void
{
    $used = ['calls' => 0, 'handoffs' => 0];
    try {
        [$name] = work($agents, 'support', [$message], $used);
        echo "  $used[calls] model calls, the next message goes to $name\n";
    } catch (RuntimeException $e) {
        echo '  stopped, ', $e->getMessage(), ": a person takes over\n";
    }
}

// Each agent is a stub for a model: it reads the messages it is given,
// nothing else, and names the next step and its text.
$claims = function (array $seen): array {
    // Proposes a refund, unless it reads another wish.
    $wish = str_contains(implode($seen), 'new lamp') ? 'new lamp' : 'refund';
    return str_starts_with(array_last($seen), 'ask_staff')
        ? ['answer', "It is lost. Staff will decide on a $wish."]
        : ['tool ask_staff', $wish];
};
// Support looks for the parcel, then passes the case on in one of two ways.
$support = fn(array $pass): Closure => fn(array $seen): array
    => match (count($seen)) {
        1 => ['tool track_parcel', 'A-1042'],
        2 => $pass,
        3 => ['answer', substr($seen[2], strlen('claims: '))],
    };
$message = 'Where is order A-1042? If it is lost, please send a new lamp, '
    . 'I do not want the money back.';
$thin = 'A-1042 is lost. Settle the case.';
$full = 'A-1042 is lost. The customer wants a new lamp and no refund. '
    . 'Ask staff once, promise nothing, say in one line what you asked for.';
foreach (['Delegation, thin brief' => ['delegate claims', $thin],
    'Delegation, full brief' => ['delegate claims', $full],
    'Handoff' => ['handoff claims', '']] as $title => $pass) {
    echo "== $title\n";
    start(['support' => $support($pass), 'claims' => $claims], $message);
}
// Invoices are nobody's job here: each agent passes the customer on.
echo "== Handoffs back and forth\n";
$agents = ['support' => fn(): array => ['handoff claims', ''],
    'claims' => fn(): array => ['handoff support', '']];
start($agents, 'Please correct my invoice.');
