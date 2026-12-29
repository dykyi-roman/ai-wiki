<?php
declare(strict_types=1);
const ALONE = 5000; // cents the assistant may refund without a yes
const OPEN = 86400; // seconds until a question, or a yes nobody used, is over
define('NOW', (int) (getenv('NOW') ?: time())); // run.sh sets the clock

$db = new PDO('sqlite:/data/shop.db');
$db->exec("CREATE TABLE IF NOT EXISTS question (id INTEGER PRIMARY KEY,
    tool TEXT, order_id TEXT, status TEXT, cents INTEGER, asker TEXT,
    words TEXT, until INTEGER, state TEXT DEFAULT 'waiting',
    by TEXT, why TEXT);
CREATE UNIQUE INDEX IF NOT EXISTS one
    ON question (order_id, status, cents) WHERE state <> 'late'");
// Before anything else: what was not answered or used in time is over.
sql($db, "UPDATE question SET state = 'late'
    WHERE state IN ('waiting', 'yes') AND until <= ?", NOW);

function sql(PDO $db, string $sql, mixed ...$values): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

// The agent wants a refund. It names the order; the program looks up the sum.
function propose(PDO $db, string $id, string $words): string
{
    $order = sql($db, 'SELECT id AS order_id, * FROM orders WHERE id = ?',
        $id)->fetch();
    if (!$order || $order['status'] === 'refunded') {
        return "nothing to refund for $id";
    }
    if ($order['cents'] <= ALONE) {
        return refund($db, $order);
    }
    // The index allows one question for an order as it is now. Otherwise the
    // agent could ask until somebody says yes, and a no would mean nothing.
    $new = sql($db, "INSERT OR IGNORE INTO question
        (tool, order_id, status, cents, asker, words, until)
        VALUES (?, ?, ?, ?, ?, ?, ?)", 'refund_order', $id, $order['status'],
        $order['cents'], "assistant for $order[customer]", $words, NOW + OPEN)
        ->rowCount();
    [$number, $state] = sql($db, "SELECT id, state FROM question
        WHERE order_id = ? AND status = ? AND cents = ? AND state <> 'late'",
        $id, $order['status'], $order['cents'])->fetch(PDO::FETCH_NUM);
    if ($state !== 'waiting') {
        return proceed($db, $number);
    }
    return $new ? "not refunded yet, staff have question $number"
        : "not refunded yet, staff already have question $number";
}

// What staff see. The program writes it; the agent's words are marked and
// cut to one short line, so that they cannot push the call out of sight.
function show(PDO $db, int $id): string
{
    $q = sql($db, 'SELECT * FROM question WHERE id = ?', $id)->fetch();
    $euros = number_format($q['cents'] / 100, 2);
    $until = gmdate('M j, H:i', $q['until']);
    $words = json_encode(mb_strimwidth($q['words'], 0, 80, '...'));
    return <<<TEXT
        $q[tool] $q[order_id]: $euros EUR, order is $q[status]
        asked by $q[asker], answer before $until UTC
        the agent's words, not checked: $words
        TEXT;
}

// A member of staff answers, in another process, minutes or hours later.
function answer(PDO $db, int $id, string $by, string $say, string $why): string
{
    $say = $say === 'yes' ? 'yes' : 'no'; // whatever is unclear is a no
    $noted = sql($db, "UPDATE question SET state = ?, by = ?, why = ?
        WHERE id = ? AND state = 'waiting'", $say, $by, $why, $id);
    return $noted->rowCount() ? "noted: $say" : 'too late, or answered before';
}

// The run goes on, in a third process. It uses the yes up first and then
// runs the call from the table; the model is not asked again.
function proceed(PDO $db, int $id): string
{
    $yes = sql($db, "UPDATE question SET state = 'used'
        WHERE id = ? AND state = 'yes'", $id)->rowCount();
    $q = sql($db, 'SELECT * FROM question WHERE id = ?', $id)->fetch();
    return $yes ? refund($db, $q)
        : "not refunded now: $q[state]" . ($q['why'] ? ", $q[why]" : '');
}

// Looks at the order again: it must still be what staff said yes to.
function refund(PDO $db, array $call): string
{
    $paid = sql($db, "UPDATE orders SET status = 'refunded' WHERE id = ?
        AND status = ? AND cents = ? AND status <> 'refunded'",
        $call['order_id'], $call['status'], $call['cents'])->rowCount();
    return $paid ? "refunded $call[order_id]"
        : "not refunded: order $call[order_id] has changed";
}

[, $what, $id] = $argv;
echo match ($what) {
    'propose' => propose($db, $id, $argv[3] ?? ''),
    'show' => show($db, (int) $id),
    'answer' => answer($db, (int) $id, $argv[3], $argv[4], $argv[5] ?? ''),
    'proceed' => proceed($db, (int) $id),
}, "\n";
