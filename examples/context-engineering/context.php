<?php
declare(strict_types=1);

final readonly class Piece
{
    public function __construct(
        public string $text,
        public array $for = [],       // the steps that need it
        public ?string $fetch = null, // the tool that brings it back
    ) {}

    public function place(string $step): string
    {
        return match (true) {
            in_array($step, $this->for, true) => 'in',
            $this->fetch !== null => 'reference',
            default => 'out',
        };
    }
}

// Builds the request that starts a step. After that, messages are only added.
function build(array $pieces, string $step): array
{
    $request = [];
    foreach ($pieces as $name => $piece) {
        $request[$name] = match ($piece->place($step)) {
            'in' => $piece->text,
            'reference' => "$name: use $piece->fetch",
            'out' => '',
        };
    }
    return array_filter($request);
}

// Stands in for a real text: here only its size matters.
$text = fn(int $size): string => str_repeat('0123456789', intdiv($size, 10));
$order = '{"order_id":"A-1042","status":"shipped","total":"59.90 EUR"}';
$both = ['where', 'refund'];

$pieces = [ // what changes least stands first
    // get_order, track_parcel, refund_order and read_file
    'four tools' => new Piece($text(1_600), for: $both),
    // sent, marked as deferred: outside the window until a search finds them
    '26 other tools' => new Piece($text(10_400), fetch: 'tool search'),
    'rules' => new Piece($text(800), for: $both),
    'return policy' => new Piece(
        $text(6_000),
        for: ['refund'],
        fetch: 'read_file returns.md',
    ),
    'five old orders' => new Piece(
        $text(9_000),
        fetch: 'get_order A-0871 to A-0875',
    ),
    'earlier chat' => new Piece($text(4_000) . 'Send it to 5 Harbour Street.'),
    // your code added this line when it stored the new address
    'notes' => new Piece('New address of C-17: 12 Mill Lane.', for: $both),
    'order A-1042' => new Piece($order, for: $both), // read again for this step
    // earlier questions and answers stay out: each message names its order
    'first question' => new Piece('Where is order A-1042?', for: ['where']),
    'second question' => new Piece('Please refund A-1042.', for: ['refund']),
];
$where = build($pieces, 'where');
$refund = build($pieces, 'refund');

$head = "%-18s %10s   %-18s   %s\n";
$row = "%-18s %10s   %-9s %8s   %-9s %8s\n";
printf($head, 'characters', 'everything', 'where is my order', 'refund');
foreach ($pieces as $name => $piece) {
    printf($row, $name, strlen($piece->text),
        $piece->place('where'), strlen($where[$name] ?? ''),
        $piece->place('refund'), strlen($refund[$name] ?? ''));
}
$all = implode(array_map(fn(Piece $piece): string => $piece->text, $pieces));
[$a, $b] = [implode($where), implode($refund)];
printf($row, 'sum', strlen($all), '', strlen($a), '', strlen($b));
$old = fn(string $s): string => str_contains($s, 'Harbour') ? 'yes' : 'no';
printf($row, 'old address inside', $old($all), '', $old($a), '', $old($b));
echo 'Start shared by both requests: ', strspn($a ^ $b, "\0"), "\n";
