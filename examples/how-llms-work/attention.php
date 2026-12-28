<?php
declare(strict_types=1);
// Attention for one word, "it". Every number here is made up by hand.

$query = [2.0, -1.0]; // "it" looks for a thing (2) and not a person (-1)
$words = [            // key: thing, person         value: order, customer
    ['word' => 'Anna',     'key' => [0.0, 2.0], 'value' => [0.0, 1.0]],
    ['word' => 'returned', 'key' => [0.0, 0.0], 'value' => [0.5, 0.5]],
    ['word' => 'A-1042',   'key' => [2.0, 0.0], 'value' => [1.0, 0.0]],
    ['word' => 'because',  'key' => [0.0, 0.0], 'value' => [0.0, 0.0]],
    ['word' => 'it',       'key' => [0.0, 0.0], 'value' => [0.0, 0.0]],
    ['word' => 'lacks',    'key' => [0.0, 0.0], 'value' => [0.5, 0.0]],
    ['word' => 'a',        'key' => [0.0, 0.0], 'value' => [0.0, 0.0]],
    ['word' => 'cable',    'key' => [2.0, 0.0], 'value' => [0.5, 0.0]],
];
$position = 4; // "it", counted from 0

$match = $masked = [];
foreach ($words as $i => ['key' => $key]) {
    // 1. Match: multiply query and key pair by pair, add up, scale down.
    $sum = $query[0] * $key[0] + $query[1] * $key[1];
    $match[$i] = $sum / sqrt(count($key));
    // 2. Mask: a later word gets minus infinity, its weight becomes 0.
    $masked[$i] = $i > $position ? -INF : $match[$i];
}
// 3. Softmax: turn the scores into weights that add up to 1.
$powers = array_map(exp(...), $masked);
$weights = array_map(fn(float $p): float => $p / array_sum($powers), $powers);

// 4. Mix: add up the values, each one multiplied by its weight.
$mix = [0.0, 0.0];
echo "word       match  weight\n";
foreach ($words as $i => ['word' => $word, 'value' => $value]) {
    $mix[0] += $weights[$i] * $value[0];
    $mix[1] += $weights[$i] * $value[1];
    printf("%-9s %6.2f  %6.2f\n", $word, $match[$i], $weights[$i]);
}
printf("%-16s  %6.2f\n", 'sum', array_sum($weights));
printf("\"it\" receives: order %.2f, customer %.2f\n", ...$mix);
