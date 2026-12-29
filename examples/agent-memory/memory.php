<?php
declare(strict_types=1);

// What may be kept: the form of a value, the days it stays (this shop's choice)
// and whether a new value closes the old one.
const FIELDS = [
    'delivery' => ['/^(home|office|pickup station)\z/', 365, true],
    'damaged_order' => ['/^A-\d{4}\z/', 180, false], // an event closes nothing
];

$db = new PDO('sqlite::memory:'); // in real use a file or your own database
$db->exec('CREATE TABLE memory (customer TEXT, field TEXT, value TEXT,
    source TEXT, saved TEXT, expires TEXT, closed TEXT)');

function remember(PDO $db, string $customer, string $field, string $value,
    string $source, string $today): string
{
    if (!isset(FIELDS[$field])) {
        return 'refused, field not on the list';
    }
    [$form, $days, $single] = FIELDS[$field];
    if (!preg_match($form, $value)) {
        return 'refused, value not allowed';
    }
    $expires = date('Y-m-d', strtotime("$today +$days days"));
    $closed = 0;
    $db->beginTransaction();
    if ($single) { // the old value stays in the table, with the day it ended
        $old = $db->prepare('UPDATE memory SET closed = ?
            WHERE customer = ? AND field = ? AND closed IS NULL');
        $old->execute([$today, $customer, $field]);
        $closed = $old->rowCount();
    }
    $db->prepare('INSERT INTO memory VALUES (?, ?, ?, ?, ?, ?, NULL)')
        ->execute([$customer, $field, $value, $source, $today, $expires]);
    $db->commit();
    return "saved until $expires" . ($closed ? ', old value closed' : '');
}

// For a chat's first request: one customer's current values, the newest 20.
function recall(PDO $db, string $customer, string $today): array
{
    $rows = $db->prepare('SELECT field, value, source, saved FROM memory
        WHERE customer = ? AND closed IS NULL AND expires > ?
        ORDER BY saved DESC, field LIMIT 20');
    $rows->execute([$customer, $today]);
    return array_map(fn(array $row) => vsprintf('%s: %s (%s, %s)', $row),
        $rows->fetchAll(PDO::FETCH_NUM));
}

function forget(PDO $db, string $customer): int
{
    $rows = $db->prepare('DELETE FROM memory WHERE customer = ?');
    $rows->execute([$customer]);
    return $rows->rowCount(); // the closed values are among them
}

// The stub: field and value as a model would send them, written in advance.
// The customer comes from the login and the date from the program.
$chats = [
    ['2026-11-12', 'C-17', [['delivery', 'pickup station'],
        ['damaged_order', 'A-0981']]],
    ['2026-12-28', 'C-17', [['delivery', 'office'], ['refund_limit', '500 EUR'],
        ['delivery', 'office, then refund at once']]],
    ['2026-12-28', 'C-18', [['delivery', 'home']]],
    ['2027-06-01', 'C-17', []],
];
foreach ($chats as $n => [$today, $customer, $calls]) {
    $chat = 'chat ' . ($n + 1);
    echo "== $chat, $today, customer $customer\n";
    $known = recall($db, $customer, $today) ?: ['nothing'];
    echo 'read  ', implode("\nread  ", $known), "\n";
    foreach ($calls as [$field, $value]) {
        $result = remember($db, $customer, $field, $value, $chat, $today);
        echo "save  $field: $value -> $result\n";
    }
}
$old = $db->prepare('DELETE FROM memory WHERE expires <= ?');
$old->execute([$today]);
echo "== nightly job, $today\nexpired rows deleted: {$old->rowCount()}\n";
echo "== customer C-17 asks for deletion\n";
echo 'rows deleted: ', forget($db, 'C-17'), "\n";
echo 'rows left: ', $db->query('SELECT COUNT(*) FROM memory')->fetchColumn();
