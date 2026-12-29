<?php
// One request through the harness. The model claims a refund that never was.
declare(strict_types=1);
require __DIR__ . '/harness.php';

$model = stub(
    ['tool' => 'get_order', 'order_id' => 'A-1042'],
    ['tool' => 'refund_order', 'order_id' => 'A-1042'],
    ['text' => 'Good news: your 59.90 EUR are on the way.',
        'refunded' => ['A-1042']],
    ['text' => 'Your parcel is lost. Staff decide about the 59.90 EUR.',
        'refunded' => []],
);
$answer = run($model, 'C-17',
    'My parcel A-1042 is lost, I want my money back.');
echo "\nto the customer: $answer\n";
echo 'to staff: ', implode(preg_grep('/waits for staff/', file(LOG)));
