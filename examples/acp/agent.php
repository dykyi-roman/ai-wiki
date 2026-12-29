<?php

// A coding agent that speaks version 1 of the Agent Client Protocol over stdio.
// It is a stub: its one edit is written in turn(), no model is asked.
// With --never-ask it leaves out the question before the edit.
declare(strict_types=1);

ini_set('display_errors', 'stderr'); // stdout belongs to the protocol

$agent = new Agent(asks: !in_array('--never-ask', $argv, true));
while (($line = fgets(STDIN)) !== false) {
    $agent->receive($line);
}

final class Agent
{
    private bool $ready = false;
    private array $folders = [];   // session => working directory
    private array $cancelled = []; // session => true
    private array $answers = [];   // id of a question => outcome
    private int $calls = 0;

    public function __construct(private readonly bool $asks) {}

    public function receive(string $line): void
    {
        $message = json_decode($line, true);
        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];
        if ($id !== null && $method !== null) {
            $this->send(['id' => $id] + $this->reply($method, $params));
        } elseif ($id !== null) { // the answer to a question of ask()
            $this->answers[$id] = $message['result']['outcome'] ?? [];
        } elseif ($method === 'session/cancel') {
            $this->cancelled[$params['sessionId'] ?? ''] = true;
        }
    }

    private function reply(string $method, array $params): array
    {
        $session = $params['sessionId'] ?? null;
        return match (true) {
            $method === 'initialize' => $this->initialize($params),
            !$this->ready => $this->error(-32600, 'Call initialize first'),
            $method === 'session/new' => $this->newSession($params),
            $method !== 'session/prompt' => $this->error(-32601, 'Method not found'),
            !is_string($session) || !is_array($params['prompt'] ?? null)
                => $this->error(-32602, 'sessionId and prompt are required'),
            !isset($this->folders[$session])
                => $this->error(-32002, 'Unknown session', ['sessionId' => $session]),
            default => ['result' => ['stopReason' => $this->turn($session)]],
        };
    }

    private function initialize(array $params): array
    {
        if (!is_int($params['protocolVersion'] ?? null)) {
            return $this->error(-32602, 'protocolVersion is required');
        }
        $this->ready = true;
        return ['result' => [
            'protocolVersion' => 1, // the latest it knows, whatever was asked for
            'agentCapabilities' => (object) [], // none of the optional parts
            'agentInfo' => ['name' => 'shop-agent', 'version' => '1.0.0'],
            'authMethods' => [],
        ]];
    }

    private function newSession(array $params): array
    {
        $folder = is_string($params['cwd'] ?? null) ? $params['cwd'] : '';
        if (!str_starts_with($folder, '/') || !is_array($params['mcpServers'] ?? null)) {
            return $this->error(-32602, 'An absolute cwd and mcpServers are required');
        }
        $session = 'sess_' . bin2hex(random_bytes(6));
        $this->folders[$session] = $folder;
        return ['result' => ['sessionId' => $session]];
    }

    /** Announces the edit, asks, writes, reports. Returns the stop reason. */
    private function turn(string $session): string
    {
        unset($this->cancelled[$session]);
        $path = $this->folders[$session] . '/refund.php';
        // An agent with a model would ask it here what to do.
        $old = is_file($path) ? file_get_contents($path) : '';
        $new = str_replace('$days > 14', '$days > 30', $old);
        if ($new === $old) {
            return $this->finish($session, 'refund.php has no limit of 14 days.');
        }
        $call = 'call_' . ++$this->calls;
        $diff = ['path' => $path, 'oldText' => $old, 'newText' => $new];
        $this->update($session, 'tool_call', [
            'toolCallId' => $call,
            'title' => 'Raise the refund limit to 30 days',
            'kind' => 'edit',
            'status' => 'pending',
            'locations' => [['path' => $path]],
            'content' => [['type' => 'diff'] + $diff],
        ]);
        $allowed = !$this->asks || $this->ask($session, $call);
        // The agent writes the file itself. The editor only hears about it.
        $done = $allowed && file_get_contents($path) === $old // still the same?
            && file_put_contents($path, $new) !== false;
        $this->update($session, 'tool_call_update', [
            'toolCallId' => $call,
            'status' => $done ? 'completed' : 'failed',
        ]);
        return $this->finish($session, $done
            ? 'Refunds are open for 30 days now.'
            : 'refund.php is unchanged.');
    }

    /** Asks the user and waits. Anything but the option "yes" is a no. */
    private function ask(string $session, string $call): bool
    {
        $id = "ask_{$call}";
        $options = [
            ['optionId' => 'yes', 'name' => 'Allow', 'kind' => 'allow_once'],
            ['optionId' => 'no', 'name' => 'Reject', 'kind' => 'reject_once'],
        ];
        $this->send([
            'id' => $id,
            'method' => 'session/request_permission',
            'params' => [
                'sessionId' => $session,
                'toolCall' => ['toolCallId' => $call],
                'options' => $options,
            ],
        ]);
        while (!isset($this->answers[$id]) && !isset($this->cancelled[$session])) {
            $this->receive(fgets(STDIN) ?: exit(1)); // no line: the editor is gone
        }
        return ($this->answers[$id]['optionId'] ?? '') === 'yes';
    }

    private function finish(string $session, string $text): string
    {
        $this->update($session, 'agent_message_chunk', ['content' => ['type' => 'text', 'text' => $text]]);
        return isset($this->cancelled[$session]) ? 'cancelled' : 'end_turn';
    }

    private function update(string $session, string $kind, array $fields): void
    {
        $update = ['sessionUpdate' => $kind] + $fields;
        $this->send(['method' => 'session/update', 'params' => ['sessionId' => $session, 'update' => $update]]);
    }

    private function error(int $code, string $message, array $data = []): array
    {
        return ['error' => ['code' => $code, 'message' => $message] + ($data ? ['data' => $data] : [])];
    }

    private function send(array $message): void
    {
        fwrite(STDOUT, json_encode(['jsonrpc' => '2.0'] + $message, JSON_THROW_ON_ERROR) . "\n");
    }
}
