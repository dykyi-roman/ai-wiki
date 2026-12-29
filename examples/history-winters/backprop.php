<?php
declare(strict_types=1);
// paid, shipped, right answer: 1 = something is wrong with the order
$orders = [[0, 0, 0], [0, 1, 1], [1, 0, 1], [1, 1, 0]];
$rate = 0.5; // how far one error may move the weights

// A unit: a bias, added each time, and a weight for each of its two inputs.
$seed = (int) ($argv[1] ?? 1986); // another number, another random start
$random = new Random\Randomizer(new Random\Engine\Mt19937($seed));
$newUnit = fn(): array => [$random->getFloat(-1, 1),
    $random->getFloat(-1, 1), $random->getFloat(-1, 1)];
[$hidden1, $hidden2, $output] = [$newUnit(), $newUnit(), $newUnit()];
// What a unit sends on: the weighted sum, squeezed between 0 and 1.
$signal = fn(array $unit, float $a, float $b): float =>
    1 / (1 + exp(-($unit[0] + $unit[1] * $a + $unit[2] * $b)));
// The unit after an error: the stronger an input, the more its weight moves.
$corrected = fn(array $unit, float $error, float $a, float $b): array =>
    [$unit[0] + $error, $unit[1] + $error * $a, $unit[2] + $error * $b];

for ($pass = 1; $pass <= 5000; $pass++) {
    $sum = 0.0;
    foreach ($orders as [$paid, $shipped, $right]) {
        // 1. Forward: through the hidden units to the answer.
        $h1 = $signal($hidden1, $paid, $shipped);
        $h2 = $signal($hidden2, $paid, $shipped);
        $answer = $signal($output, $h1, $h2);
        // 2. Error back: each hidden unit gets its share through its weight.
        $error = $rate * ($right - $answer) * $answer * (1 - $answer);
        $error1 = $error * $output[1] * $h1 * (1 - $h1);
        $error2 = $error * $output[2] * $h2 * (1 - $h2);
        // 3. Change the weights, each a little against the error.
        $output = $corrected($output, $error, $h1, $h2);
        $hidden1 = $corrected($hidden1, $error1, $paid, $shipped);
        $hidden2 = $corrected($hidden2, $error2, $paid, $shipped);
        $sum += ($right - $answer) ** 2;
    }
    if (in_array($pass, [1, 1000, 1500, 5000], true)) {
        printf("pass %4d: error %.4f\n", $pass, $sum);
    }
}
echo "\npaid  shipped  answer  hidden 1  hidden 2\n";
foreach ($orders as [$a, $b]) {
    $h = [$signal($hidden1, $a, $b), $signal($hidden2, $a, $b)];
    printf("%4d%9d%8.2f%10.2f%10.2f\n", $a, $b, $signal($output, ...$h), ...$h);
}
