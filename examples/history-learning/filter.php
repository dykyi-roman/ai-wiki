<?php
declare(strict_types=1);
// A mug from the catalog, 10 by 8 pixels: # is dark, . is light.
$mug = [
    '..........',
    '.######...',
    '.#########',
    '.######..#',
    '.######..#',
    '.#########',
    '.######...',
    '..........',
];
$dark = fn(int $x, int $y): int => $mug[$y][$x] === '#' ? 1 : 0;

// Two filters of 2 by 2 numbers, written by hand.
$filters = [
    [[-1, 1], [-1, 1]], // left edge: light on the left, dark on the right
    [[-1, -1], [1, 1]], // top edge: light above, dark below
];

$maps = [];
foreach ($filters as $i => [[$a, $b], [$c, $d]]) {
    // Slide the filter over the mug, one pixel at a time.
    for ($y = 0; $y < 7; $y++) {
        $maps[$i][$y] = '';
        for ($x = 0; $x < 9; $x++) {
            // Four pixels times the four numbers, added up.
            $sum = $a * $dark($x, $y) + $b * $dark($x + 1, $y)
                + $c * $dark($x, $y + 1) + $d * $dark($x + 1, $y + 1);
            $maps[$i][$y] .= $sum > 0 ? $sum : '.';
        }
    }
}

echo "mug          left edges   top edges\n";
foreach ($mug as $y => $row) {
    [$left, $top] = [$maps[0][$y] ?? '', $maps[1][$y] ?? ''];
    echo rtrim(sprintf('%-13s%-13s%s', $row, $left, $top)), "\n";
}
