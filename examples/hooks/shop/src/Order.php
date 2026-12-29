<?php
declare(strict_types=1);

final readonly class Order
{
    public function __construct(public string $id, public int $totalCents) {}
}
