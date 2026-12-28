<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Mcp\Server\Exception\ToolCallException;
use Mcp\Server\Server;
use Mcp\Server\Transport\StdioTransport;

// Stands in for the order database.
$orders = [
    'A-1042' => ['id' => 'A-1042', 'status' => 'shipped', 'total' => '59.90 EUR'],
    'A-1043' => ['id' => 'A-1043', 'status' => 'paid', 'total' => '12.00 EUR'],
];

$getOrder = static function (string $order_id) use ($orders): array {
    return $orders[$order_id] ?? throw new ToolCallException(
        "No order {$order_id}. Ids look like A-1042. Ask the customer again.",
    );
};

$server = Server::builder()
    ->setServerInfo('shop-orders', '1.0.0')
    ->addTool(
        handler: $getOrder,
        name: 'get_order',
        description: 'Returns status and total of one order. Changes nothing.',
        inputSchema: [
            'type' => 'object',
            'properties' => [
                'order_id' => [
                    'type' => 'string',
                    'description' => 'Like A-1042',
                ],
            ],
            'required' => ['order_id'],
        ],
    )
    ->build();

exit($server->run(new StdioTransport()));
