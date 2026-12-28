<?php
declare(strict_types=1);

// Made-up scores for the word after "Your order is", highest first.
const SCORES = [
    'shipped' => 5.0, 'packed' => 4.2, 'paid' => 3.5,
    'delayed' => 3.0, 'lost' => 2.0, 'refunded' => 1.0,
];

// Turns scores into percentages (softmax).
function shares(array $scores, float $temperature): array
{
    return rescale(array_map(fn($s) => exp($s / $temperature), $scores));
}

function rescale(array $values): array
{
    return array_map(fn($v) => 100 * $v / array_sum($values), $values);
}

function topK(array $shares, int $k): array
{
    return array_slice($shares, 0, $k);
}

// The shortest list from the top that adds up to at least $p percent.
function topP(array $shares, float $p): array
{
    $k = 1;
    while ($k < count($shares) && array_sum(topK($shares, $k)) < $p) {
        $k++;
    }
    return topK($shares, $k);
}

function row(string $title, array $shares): void
{
    printf('%-20s', $title);
    foreach (array_keys(SCORES) as $word) {
        $share = $shares[$word] ?? null; // null: cut off
        printf('%10s', $share === null ? '-' : sprintf('%.1f%%', $share));
    }
    echo "\n";
}

vprintf(str_repeat(' ', 20) . str_repeat('%10s', 6) . "\n", array_keys(SCORES));
foreach (['0.5', '1.0', '2.0'] as $t) {
    row("temperature $t", shares(SCORES, (float) $t));
}
$normal = shares(SCORES, 1.0);
$kept = topP($normal, 90);
row('1.0, then top-k 3', rescale(topK($normal, 3)));
row('1.0, then top-p 0.9', rescale($kept));
row('2.0, then top-p 0.9', rescale(topP(shares(SCORES, 2.0), 90)));
row('top-p 0.9, then 2.0', shares(array_intersect_key(SCORES, $kept), 2.0));
