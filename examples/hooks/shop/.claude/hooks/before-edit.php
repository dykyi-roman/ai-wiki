<?php
declare(strict_types=1);
// PreToolUse, Edit|Write: a migration on the branch main stays as it is.

function refuse(string $why): never
{
    fwrite(STDERR, "$why\n"); // the agent reads this line
    exit(2); // 2 is a refusal, 1 would mean that the hook is broken
}

$event = json_decode(stream_get_contents(STDIN), true);
$file = $event['tool_input']['file_path'] ?? null;
if (!is_string($file)) {
    refuse('before-edit.php: no file_path in the event, so nothing is edited.');
}
$root = realpath(__DIR__ . '/../..');
// quotePath=false keeps names with letters outside ASCII as they are.
$list = 'git -c core.quotePath=false -C ' . escapeshellarg($root)
    . ' ls-tree -r --name-only main migrations/';
exec("$list 2>/dev/null", $released, $code);
if ($code !== 0) {
    refuse('before-edit.php: cannot read main, so nothing is edited.');
}
$released = array_map(fn($name) => "$root/$name", $released);
// realpath() resolves links and ".."; for a file that is not there it is false.
if (in_array(realpath($file), $released, true)) {
    refuse('Released migrations are not edited.'
        . ' Add a new file in migrations/.');
}
