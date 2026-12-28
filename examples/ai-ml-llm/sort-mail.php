<?php
declare(strict_types=1);

$sorted = [ // the training data: ten mails, sorted by hand
    'delivery' => [
        'Where is my order? The parcel has not arrived yet.',
        'The tracking page has not changed for a week.',
        'The courier left my parcel at the wrong address.',
        'When will order A-1042 be shipped?',
    ],
    'refund' => [
        'I sent the shoes back. When do I get my money?',
        'The lamp arrived broken. Please refund it.',
        'Cancel the order, I want my money back.',
    ],
    'invoice' => [
        'Please send me the invoice for order A-1042.',
        'The VAT number on the invoice is wrong.',
        'Our company needs a receipt with the full address.',
    ],
];
$new = [
    'My parcel has not moved for a week.',
    'The package is late.',
    'The invoice came, but where are the shoes?',
    'I want an invoice for my shoes.',
];

function words(string $text): array
{
    return str_word_count(strtolower($text), 1);
}

// Learning: count how often each word stands in the mails of each label.
$start = hrtime(true);
$count = array_map(
    fn(array $mails) => array_count_values(words(implode(' ', $mails))),
    $sorted,
);
$known = array_merge(...array_values($count));
foreach (['parcel', 'money', 'invoice'] as $word) {
    echo "$word: ";
    echo json_encode(array_map(fn($words) => $words[$word] ?? 0, $count)), "\n";
}

// Sorting: each label starts with its number of mails; each known word then
// multiplies the score by the word's share among the words of that label.
foreach ($new as $text) {
    $score = [];
    foreach ($count as $label => $words) {
        $score[$label] = count($sorted[$label]);
        foreach (words($text) as $word) {
            if (isset($known[$word])) { // a word it has never seen says nothing
                // + 1 for every known word: a label whose mails lack this word
                // loses score, but does not drop to zero.
                $score[$label] *= (($words[$word] ?? 0) + 1)
                    / (array_sum($words) + count($known));
            }
        }
    }
    echo "\n$text\n";
    foreach ($score as $label => $s) {
        printf("  %-8s %3.0f%%\n", $label, 100 * $s / array_sum($score));
    }
    $best = array_search(max($score), $score);
    $sure = $score[$best] / array_sum($score) >= 0.8;
    echo '  -> ', $sure ? $best : 'ask a person', "\n";
}
printf("\nLearning and sorting: %.2f ms\n", (hrtime(true) - $start) / 1e6);
