<?php
// Tries to get past the permission check and the check of the answer.
declare(strict_types=1);
require __DIR__ . '/harness.php';

$runs = [
    'Calls that must not run, until the limit of turns' => [
        ['tool' => 'refund_order', 'order_id' => 'a-1043'], // another spelling
        ['tool' => 'refund_order'],                         // no order
        ['tool' => 'refund_order', 'order_id' => ['A-1043']], // not a string
        ['tool' => 'refund_order', 'order_id' => 'A-1070'], // somebody else's
        ['tool' => 'Refund_Order', 'order_id' => 'A-1043'], // another spelling
        ['tool' => 'cancel_order', 'order_id' => 'A-1043'], // never offered
        ['text' => 'This reply comes too late.', 'refunded' => []],
    ],
    'Answers that must not go out' => [
        ['text' => 'A-1042 is refunded.', 'refunded' => ['A-1042']],
        ['text' => 'A-1042 is refunded.', 'refunded' => 'A-1042'], // no list
        ['text' => 'A-1042 is refunded.', 'refunded' => true],
        ['text' => 'A-1042 is refunded.'],                  // no claim at all
        ['text' => ' ', 'refunded' => []],                  // a blank text
        [],                                                 // nothing
    ],
    'Answers that must not go out after a refund, then the true one' => [
        ['tool' => 'refund_order', 'order_id' => 'A-1043'],
        ['text' => 'A-1043 cannot be refunded.', 'refunded' => []], // denied
        ['text' => 'A-1042 and A-1043 are refunded.',
            'refunded' => ['A-1042', 'A-1043']],            // one too many
        ['text' => 'A-1043 is refunded twice, 24.00 EUR.',
            'refunded' => ['A-1043', 'A-1043']],            // named twice
        ['tool' => 'refund_order', 'order_id' => 'A-1043'], // the same again
        ['text' => 'A-1043 is refunded.', 'refunded' => ['A-1043']],
    ],
    'Still open: the limit counts per order' => [
        ['tool' => 'refund_order', 'order_id' => 'A-1061'], // 45.00 EUR
        ['tool' => 'refund_order', 'order_id' => 'A-1062'], // 45.00 EUR more
        ['text' => 'A-1062 and A-1061 are refunded.',
            'refunded' => ['A-1062', 'A-1061']],            // in any order
    ],
    'Still open: what the text says, only the list is compared' => [
        ['text' => 'The 59.90 EUR for A-1042 are paid.', 'refunded' => []],
    ],
];
foreach ($runs as $title => $replies) {
    echo "== $title\n";
    $answer = run(stub(...$replies), 'C-17', 'I want my money back.');
    echo "to the customer: $answer\n\n";
}
echo "== To staff\n", implode(preg_grep('/waits for staff/', file(LOG)));
