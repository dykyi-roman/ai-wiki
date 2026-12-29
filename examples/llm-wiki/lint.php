<?php
declare(strict_types=1);
// The half of a lint that needs no model: dead links, pages that no other page
// links to, pages missing in the index, pages whose source has changed.
// Expects all pages in wiki/, no subfolders, and links like [text](file.md).
chdir(__DIR__);

$pages = $inbound = $found = [];
foreach (glob('wiki/*.md') as $file) {
    $text = file_get_contents($file);
    preg_match_all('/\]\(([\w.\/-]+\.md)/', $text, $links);
    preg_match_all('/^ *- (raw\/\S+) ?(\S*)$/m', $text, $head);
    $pages[basename($file)] =
        [array_unique($links[1]), array_combine($head[1], $head[2])];
}

foreach ($pages as $page => [$links]) {
    foreach ($links as $target) {
        if (!is_file("wiki/$target")) {
            $found[] = "$page: link to $target leads nowhere";
        }
        if ($target !== $page) {
            $inbound[$target][] = $page;
        }
    }
}

$lists = ['index.md', 'log.md']; // a link from these does not join two topics
foreach ($pages as $page => [, $sources]) {
    if (in_array($page, $lists, true)) {
        continue;
    }
    $from = $inbound[$page] ?? [];
    if (!in_array('index.md', $from, true)) {
        $found[] = "$page: missing in index.md";
    }
    if (array_diff($from, $lists) === []) {
        $found[] = "$page: no page links here";
    }
    if ($sources === []) {
        $found[] = "$page: names no source";
    }
    foreach ($sources as $file => $hash) {
        if (!is_file($file)) {
            $found[] = "$page: $file is gone";
        } elseif (substr(hash_file('sha256', $file), 0, 8) !== $hash) {
            $found[] = "$page: $file has changed";
        }
    }
}

sort($found);
echo implode("\n", [...$found, count($found) . ' findings']), "\n";
exit($found ? 1 : 0); // with 1, an automatic check can hold back a merge
