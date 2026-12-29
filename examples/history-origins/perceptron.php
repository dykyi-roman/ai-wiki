<?php
declare(strict_types=1);
// Each order: two yes-or-no facts and the right answer (1 = yes, 0 = no).
$tasks = [
    'late OR damaged: ask a person' =>
        [[0, 0, 0], [0, 1, 1], [1, 0, 1], [1, 1, 1]],
    'paid OR shipped, but not both: something is wrong' =>
        [[0, 0, 0], [0, 1, 1], [1, 0, 1], [1, 1, 0]],
];

foreach ($tasks as $task => $orders) {
    echo "$task\n";
    $weight1 = $weight2 = $threshold = 0; // the neuron knows nothing yet

    for ($pass = 1; $pass <= 1000; $pass++) {
        $wrong = 0;
        foreach ($orders as [$first, $second, $right]) {
            $sum = $weight1 * $first + $weight2 * $second;
            $answer = $sum > $threshold ? 1 : 0;

            // The learning rule. A right answer: $error is 0, nothing changes.
            // A missed "yes" (1) makes the next "yes" easier, a wrong "yes"
            // (-1) makes it harder. Only facts that were present count.
            $error = $right - $answer;
            $weight1 += $error * $first;
            $weight2 += $error * $second;
            $threshold -= $error;
            $wrong += abs($error);
        }
        if ($pass <= 4 || $pass === 1000) {
            echo "  pass $pass: $wrong of 4 wrong, weights now $weight1",
                " and $weight2, threshold $threshold\n";
        }
        if ($wrong === 0) {
            break; // all four orders answered right: the task is learned
        }
    }
}
