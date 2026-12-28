<?php
declare(strict_types=1);

const LIMIT = 5_000; // cents; above it a member of staff decides

// The model may ask for a refund. This code decides, and it reads no prompt.
function refund(string $id, array $orders, bool $staffAgreed = false): string
{
    $cents = $orders[$id]; // from the order service, not from the model
    if ($cents > LIMIT && !$staffAgreed) {
        return "$id: refused, a member of staff has to agree";
    }
    return "$id: refunded";
}

$orders = ['A-1042' => 5_990];
echo refund('A-1042', $orders), "\n";
echo refund('A-1042', $orders, staffAgreed: true), "\n";
