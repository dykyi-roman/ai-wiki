<?php
declare(strict_types=1);
// Three APIs, one shape of answer. Nothing is sent: the files in answers/
// are written by hand, in the form that the three makers document.

require __DIR__ . '/requests.php';

final readonly class Answer // all that the rest of the program sees
{
    public function __construct(
        public string $text,
        public string $ended,
        public ?int $in = null, // tokens
        public ?int $out = null,
        public ?string $id = null, // for the next turn
    ) {}
}

const ENDED = [ // the words of the makers, by what they mean for the program
    'done' => ['end_turn', 'stop_sequence', 'completed'],
    'cut off' => ['max_tokens', 'model_context_window_exceeded',
        'max_output_tokens', 'incomplete'],
    'refused' => ['refusal', 'content_filter', 'safety', 'recitation',
        'spii', 'language', 'prohibited_content', 'blocklist',
        'content_blocked'],
    'tool' => ['tool_use', 'function_call', 'requires_action'],
];

function ended(string $word): string
{
    $key = array_find_key(ENDED, fn($list) => in_array($word, $list, true));
    return $key ?? $word; // a word that is not in the list stays as it came
}

// The content of all entries of one type, in one list.
function blocks(array $entries, string $type): array
{
    $hits = array_filter($entries, fn($e) => $e['type'] === $type);
    return array_merge(...array_column($hits, 'content'));
}

// The text of all blocks of one type.
function text(array $blocks, string $type): string
{
    $hits = array_filter($blocks, fn($b) => $b['type'] === $type);
    return implode('', array_column($hits, 'text'));
}

function readAnthropic(array $a): Answer
{
    $u = $a['usage']; // cached input is counted separately
    $in = $u['input_tokens'] + ($u['cache_read_input_tokens'] ?? 0)
        + ($u['cache_creation_input_tokens'] ?? 0);
    return new Answer(text($a['content'], 'text'), ended($a['stop_reason']),
        $in, $u['output_tokens'], $a['id']);
}

function readOpenAI(array $a): Answer
{
    $blocks = blocks($a['output'], 'message');
    $types = array_column([...$a['output'], ...$blocks], 'type');
    $word = match (true) {
        in_array('refusal', $types, true) => 'refusal',
        $a['status'] === 'incomplete' =>
            $a['incomplete_details']['reason'] ?? 'incomplete',
        in_array('function_call', $types, true) => 'function_call',
        default => $a['status'],
    };
    return new Answer(text($blocks, 'output_text'), ended($word),
        $a['usage']['input_tokens'] ?? null,
        $a['usage']['output_tokens'] ?? null, $a['id']);
}

function readGoogle(array $a): Answer
{
    if (isset($a['error'])) { // a blocked answer comes as an error
        return new Answer('', ended($a['error']['code']));
    }
    $u = $a['usage']; // thoughts are counted separately
    $out = $u['total_output_tokens'] + ($u['total_thought_tokens'] ?? 0);
    return new Answer(text(blocks($a['steps'], 'model_output'), 'text'),
        ended($a['status']), $u['total_input_tokens'], $out, $a['id']);
}

$makers = [ // to change the maker, change the name that the program asks for
    'anthropic' => [askAnthropic(...), readAnthropic(...)],
    'openai' => [askOpenAI(...), readOpenAI(...)],
    'google' => [askGoogle(...), readGoogle(...)],
];
echo "answer             ended      in    out  text\n";
foreach (['anthropic', 'openai', 'google',
    'anthropic-refused', 'openai-cut', 'google-refused'] as $name) {
    [$ask, $read] = $makers[strtok($name, '-')];
    $a = $read(send($ask('Where is my order A-1042?'), $name));
    printf("%-18s %-8s %4s %6s  %s\n", $name, $a->ended,
        $a->in ?? '-', $a->out ?? '-', $a->text ?: '-');
}
