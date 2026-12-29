<?php
declare(strict_types=1);
// Invented data: a person saw two answers of a shop's assistant and took one;
// it stands first. Here each answer is reduced to the traits it has.
$choices = [
    ['polite sure', 'sure'],              ['polite sure', 'polite'],
    ['polite sure', 'right'],             ['polite sure', 'sure right'],
    ['polite sure', 'polite right'],      ['sure', 'sure right'],
    ['polite right', 'polite'],           ['polite right', 'sure'],
    ['polite sure right', 'polite sure'], ['sure right', 'polite'],
    ['sure right', 'polite sure right'],  ['sure right', 'right'],
];
$weights = ['polite' => 0.0, 'sure' => 0.0, 'right' => 0.0];

// The reward of an answer: the weights of its traits, added up.
$reward = fn(string $answer, array $weights): float => array_sum(
    array_intersect_key($weights, array_flip(explode(' ', $answer))),
);

for ($round = 1; $round <= 5000; $round++) {
    foreach ($choices as [$taken, $other]) {
        // How probable is this choice, by the weights so far?
        $lead = $reward($taken, $weights) - $reward($other, $weights);
        $chance = 1 / (1 + exp(-$lead));
        // The bigger the surprise, the bigger the step.
        $step = 0.01 * (1 - $chance);
        foreach (explode(' ', $taken) as $trait) {
            $weights[$trait] += $step;
        }
        foreach (explode(' ', $other) as $trait) {
            $weights[$trait] -= $step;
        }
    }
}

foreach ($weights as $trait => $weight) {
    // Of the pairs in which only one answer had the trait, how many did it win?
    $only = fn($a, $b) => str_contains($a, $trait) && !str_contains($b, $trait);
    $won = count(array_filter($choices, fn($c) => $only($c[0], $c[1])));
    $lost = count(array_filter($choices, fn($c) => $only($c[1], $c[0])));
    printf("%-7s won %d, lost %d, weight %.2f\n", $trait, $won, $lost, $weight);
}
echo "\nCan the blue mug go into the dishwasher? (It cannot.)\n";
printf("%.2f  Yes, of course. Enjoy!\n", $reward('polite sure', $weights));
printf("%.2f  I think it is hand wash only.\n", $reward('right', $weights));
