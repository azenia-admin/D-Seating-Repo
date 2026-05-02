<?php

declare(strict_types=1);

/**
 * Extract PRD sections 4-10 into EVENT_FUNCTIONALITY.md (exact text match).
 *
 * Usage:
 *   php scripts/extract_event_functionality.php
 */

$root = dirname(__DIR__);
$prdPath = $root . DIRECTORY_SEPARATOR . 'Azenia_PRD_Detailed_Final.md';
$outPath = $root . DIRECTORY_SEPARATOR . 'EVENT_FUNCTIONALITY.md';

if (!is_file($prdPath)) {
    fwrite(STDERR, "Missing PRD file: {$prdPath}\n");
    exit(1);
}

$lines = file($prdPath, FILE_IGNORE_NEW_LINES);
if ($lines === false) {
    fwrite(STDERR, "Could not read PRD file.\n");
    exit(1);
}

$startNeedle = '4. Organizer Event Dashboard Landing';
$endNeedle = '11. Registration Module: Ticket Types';

$start = null;
$end = null;

foreach ($lines as $i => $line) {
    if ($start === null && trim($line) === $startNeedle) {
        $start = $i;
        continue;
    }
    if ($start !== null && trim($line) === $endNeedle) {
        $end = $i; // stop before section 11
        break;
    }
}

if ($start === null) {
    fwrite(STDERR, "Could not find start section: {$startNeedle}\n");
    exit(1);
}
if ($end === null) {
    // If the end needle moves, fall back to EOF.
    $end = count($lines);
}

$extracted = array_slice($lines, $start, $end - $start);

$header = [
    '# Event Functionality (Extracted from PRD)',
    '',
    'Source: `Azenia_PRD_Detailed_Final.md`',
    'Scope: Sections **4 → 10** (exact text as in PRD).',
    '',
];

// Normalize: keep original line content; only trim excessive trailing blank lines at end.
$out = array_merge($header, $extracted);
while (count($out) > 0 && trim((string) end($out)) === '') {
    array_pop($out);
}
$out[] = '';

$bytes = file_put_contents($outPath, implode("\n", $out));
if ($bytes === false) {
    fwrite(STDERR, "Failed writing: {$outPath}\n");
    exit(1);
}

fwrite(STDOUT, "Wrote: {$outPath}\n");

