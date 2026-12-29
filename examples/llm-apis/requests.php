<?php
declare(strict_types=1);
// One function per maker builds a request: address, headers, body.

const RULES = 'Answer for a shop. A-1042: a lamp, 59.90 EUR, shipped.';
const LIMIT = 32_768; // the longest answer, in tokens
const MODELS = [ // names can end: keep them in one place, the configuration
    'anthropic' => 'claude-opus-5-6',
    'openai' => 'gpt-6.2-sol',
    'google' => 'gemini-helium',
];

function askAnthropic(string $question): array
{
    return ['https://api.anthropic.com/v1/messages', [
        'Authorization' => 'Bearer ' . getenv('ANTHROPIC_API_KEY'),
        'anthropic-version' => '2026-10-21',
        'Content-Type' => 'application/json',
    ], [
        'model' => MODELS['anthropic'],
        'max_tokens' => LIMIT,
        'system' => RULES,
        'messages' => [['role' => 'user', 'content' => $question]],
    ]];
}

function askOpenAI(string $question): array
{
    return ['https://api.openai.com/v1/responses', [
        'Authorization' => 'Bearer ' . getenv('OPENAI_API_KEY'),
        'Content-Type' => 'application/json',
    ], [
        'model' => MODELS['openai'],
        'max_output_tokens' => LIMIT,
        'input' => [
            ['role' => 'developer', 'content' => RULES],
            ['role' => 'user', 'content' => $question],
        ],
    ]];
}

function askGoogle(string $question): array
{
    return ['https://generativelanguage.googleapis.com/v1/interactions', [
        'x-goog-api-key' => getenv('GEMINI_API_KEY'),
        'Api-Revision' => '2026-05-20',
        'Content-Type' => 'application/json',
    ], [
        'model' => MODELS['google'],
        'system_instruction' => RULES,
        'generation_config' => ['max_output_tokens' => LIMIT],
        'input' => $question,
    ]];
}

// Stands in for the network: takes a request and returns a recorded answer.
function send(array $request, string $name): array
{
    $json = file_get_contents(__DIR__ . "/answers/$name.json");
    return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
}
