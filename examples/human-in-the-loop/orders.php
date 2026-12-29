<?php
// Stands in for the order service: creates four orders, or, with an order
// number, plays the colleague who refunds that order by hand.
declare(strict_types=1);
$db = new PDO('sqlite:/data/shop.db');
if (isset($argv[1])) {
    $db->prepare("UPDATE orders SET status = 'refunded' WHERE id = ?")
        ->execute([$argv[1]]);
    exit("(a colleague refunds $argv[1])\n");
}
$db->exec("CREATE TABLE orders
    (id TEXT PRIMARY KEY, customer TEXT, status TEXT, cents INTEGER);
INSERT INTO orders VALUES ('A-1042', 'C-17', 'shipped', 5990),
    ('A-1043', 'C-17', 'paid', 1200), ('A-1047', 'C-21', 'shipped', 5990),
    ('A-1051', 'C-34', 'packed', 5990)");
