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
// realpath() resolves links and ".."; for a file that is not there it is false.
$file = realpath($file);
if (!$file || !str_contains($file, '/migrations/')) {
    exit(0); // the plugin is on in other projects, too
}
// git looks in the folder of the file, wherever the session was started. If
// main has the file, git answers with its path in the repository.
$git = proc_open(['git', '-C', dirname($file), 'ls-tree', '-z', '--full-name',
    '--name-only', 'main', '--', $file], [1 => ['pipe', 'w']], $pipes);
$released = stream_get_contents($pipes[1]);
if (proc_close($git) !== 0) {
    refuse('before-edit.php: cannot read main, so nothing is edited.');
}
if (str_starts_with($released, 'migrations/')) {
    refuse('Released migrations are not edited.'
        . ' Add a new file in migrations/.');
}
