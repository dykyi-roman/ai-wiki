<?php
declare(strict_types=1);

// Invented: one agent tries ten jobs of a shop, each of them ten times.
// job => [minutes a person needs, how many of the ten attempts worked]
$jobs = [
    'fix a typo in the footer'      => [1, 10],
    'change the shipping fee'       => [2, 10],
    'add a column to the orders'    => [4, 9],
    'sort products by price'        => [8, 9],
    'test the discount rules'       => [15, 8],
    'mail the tracking number'      => [30, 6],
    'import a price list'           => [60, 5],
    'add a second currency'         => [120, 4],
    'let customers return an order' => [240, 2],
    'replace the payment module'    => [480, 1],
];

// The longer the job, the smaller the chance. The curve for it:
// chance = 1 / (1 + exp(-(a + b * x))), where x = log2(minutes)
function chance(float $a, float $b, float $minutes): float
{
    return 1 / (1 + exp(-($a + $b * log($minutes, 2))));
}

// Move a and b a little, 200,000 times, until the curve fits the attempts.
$a = $b = 0.0;
for ($round = 0; $round < 200_000; $round++) {
    $moveA = $moveB = 0.0;
    foreach ($jobs as [$minutes, $worked]) {
        $miss = $worked - 10 * chance($a, $b, $minutes);
        $moveA += $miss;
        $moveB += $miss * log($minutes, 2);
    }
    $a += 0.0005 * $moveA;
    $b += 0.0005 * $moveB;
}

// Read the curve backwards: at which length is the chance 50, 80, 95%?
foreach ([0.50, 0.80, 0.95] as $wanted) {
    $minutes = 2 ** ((log($wanted / (1 - $wanted)) - $a) / $b);
    printf("%d%% chance: jobs of %d minutes\n", $wanted * 100, round($minutes));
}
