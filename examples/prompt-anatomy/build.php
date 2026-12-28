<?php
declare(strict_types=1);
// Builds one request for three APIs and prints it. Nothing is sent.

$rules = "You are a shop's assistant. Never promise refunds."; // by the shop
$policy = 'Returns: 30 days.';      // the shop's own text, found by a search
$question = 'Can I return A-1042?'; // typed by the customer

// No text from outside may bring its own <policy> tag.
$data = fn(string $text): string => htmlspecialchars($text, ENT_NOQUOTES);

// The policy is material, no rule: user message, tagged, above the question.
$user = "<policy>{$data($policy)}</policy>\n\n{$data($question)}";

$requests = [
    'Claude, Messages API' => [
        'model' => 'claude-opus-5-6',
        'max_tokens' => 1024,
        'system' => $rules,
        'messages' => [
            ['role' => 'user', 'content' => $user],
        ],
    ],
    'OpenAI, Responses API' => [
        'model' => 'gpt-6.3-astra',
        'input' => [
            ['role' => 'developer', 'content' => $rules],
            ['role' => 'user', 'content' => $user],
        ],
    ],
    'Gemini, Interactions API' => [
        'model' => 'gemini-helium',
        'system_instruction' => $rules,
        'input' => $user,
    ],
];
foreach ($requests as $api => $body) {
    $json = json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    echo "# $api\n", str_replace('    ', '  ', $json), "\n";
}
