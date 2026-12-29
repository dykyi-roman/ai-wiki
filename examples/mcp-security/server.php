<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\Key;
use Http\Discovery\Psr17Factory;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Exception\ToolCallException;
use Mcp\Server\RequestContext;
use Mcp\Server\Server;
use Mcp\Server\Transport\Http\Middleware;
use Mcp\Server\Transport\Http\OAuth;
use Mcp\Server\Transport\StatelessHttpTransport;

const LOGIN = 'https://login.shop.example';
const SERVER = 'https://orders.shop.example/mcp';

// 1. Is the token genuine, unexpired, from our login and meant for this server?
$tokens = new OAuth\JwtTokenValidator(
    issuer: LOGIN,
    audience: SERVER,
    keys: ['shop-1' => new Key(file_get_contents('/tmp/shop-1.pem'), 'RS256')],
    tokenType: 'at+jwt', // access tokens only; the default checks no type
);
// 2. Does it carry the right this tool needs? Without a policy nobody asks.
$scopes = new OAuth\ScopePolicy(
    default: ['orders:read'],
    tools: ['refund_order' => ['orders:refund']],
);
// 3. Is it an order of this caller? A scope opens a tool, not every order.
$orders = ['shipping' => ['A-1042' => ['shipped', '59.90 EUR']]]; // by partner
$find = function (string $id, RequestContext $call) use ($orders): array {
    $partner = $call->getAccessToken()?->getSubject() ?? '';
    return $orders[$partner][$id]
        ?? throw new ToolCallException("You have no order $id.");
};

$server = Server::builder()->setServerInfo('shop-orders', '2.0.0')
    ->addTool(
        name: 'get_order',
        description: 'Returns status and total of one order. Changes nothing.',
        annotations: new ToolAnnotations(readOnlyHint: true),
        handler: fn (string $order_id, RequestContext $call): string
            => "$order_id: " . implode(', ', $find($order_id, $call)),
    )
    ->addTool(
        name: 'refund_order',
        description: 'Pays the total of one order back. Cannot be undone.',
        annotations: new ToolAnnotations(destructiveHint: true),
        handler: fn (string $order_id, RequestContext $call): string
            => "$order_id: refund of " . $find($order_id, $call)[1] . ' (stub)',
    )
    ->buildStateless();

// What a client without a token may read: where to log in.
$metadata = new OAuth\ProtectedResourceMetadata(
    resource: SERVER,
    authorizationServers: [LOGIN],
    scopesSupported: ['orders:read'],
);
// This list replaces the default one, so it names the check of Host and Origin.
$transport = new StatelessHttpTransport($server, middleware: [
    new Middleware\DnsRebindingProtectionMiddleware(['orders.shop.example']),
    new Middleware\ProtectedResourceMetadataMiddleware($metadata),
    new Middleware\AuthorizationMiddleware($tokens, $metadata, $scopes),
]);
$request = (new Psr17Factory())->createServerRequestFromGlobals();
$response = $transport->handle($request);

foreach ($response->getHeaders() as $name => $values) {
    header("$name: " . implode(', ', $values));
}
// Status last: PHP turns a response with WWW-Authenticate into a 401.
http_response_code($response->getStatusCode());
echo $response->getBody();
