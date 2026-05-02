<?php

declare(strict_types=1);

use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;

require __DIR__ . '/../vendor/autoload.php';

/**
 * Minimal DOCX -> Markdown converter for PRD-style docs.
 *
 * Usage:
 *   php scripts/docx_to_md.php "C:\path\file.docx" "output.md"
 */

function md_escape_pipes(string $s): string
{
    return str_replace('|', '\|', $s);
}

function text_from_element(mixed $el): string
{
    if ($el === null) {
        return '';
    }
    if (is_string($el)) {
        return $el;
    }

    if (method_exists($el, 'getText')) {
        /** @var mixed $t */
        $t = $el->getText();
        return is_string($t) ? $t : '';
    }

    if ($el instanceof AbstractContainer && method_exists($el, 'getElements')) {
        $parts = [];
        foreach ($el->getElements() as $child) {
            $parts[] = text_from_element($child);
        }
        return trim(implode('', $parts));
    }

    return '';
}

function heading_prefix_from_style(?string $styleName): string
{
    if (!$styleName) {
        return '';
    }
    if (preg_match('/Heading\s*([1-6])/i', $styleName, $m)) {
        $lvl = (int) $m[1];
        return str_repeat('#', max(1, min(6, $lvl))) . ' ';
    }
    return '';
}

function write_paragraph(array &$out, mixed $el): void
{
    $text = trim(text_from_element($el));
    if ($text === '') {
        $out[] = '';
        return;
    }

    $styleName = null;
    if (method_exists($el, 'getParagraphStyle')) {
        $ps = $el->getParagraphStyle();
        if (is_object($ps) && method_exists($ps, 'getName')) {
            $styleName = $ps->getName();
        }
    } elseif (method_exists($el, 'getStyle')) {
        $st = $el->getStyle();
        if (is_object($st) && method_exists($st, 'getName')) {
            $styleName = $st->getName();
        }
    }

    $prefix = heading_prefix_from_style(is_string($styleName) ? $styleName : null);
    $out[] = $prefix . $text;
    $out[] = '';
}

function write_list_item(array &$out, ListItem $el): void
{
    $text = trim(text_from_element($el));
    if ($text === '') {
        return;
    }
    // Default to unordered bullets; most PRDs don't need exact numbering here.
    $out[] = '- ' . $text;
}

function write_table(array &$out, Table $table): void
{
    $rows = $table->getRows();
    if (!$rows) {
        $out[] = '';
        return;
    }

    $grid = [];
    foreach ($rows as $row) {
        $cells = $row->getCells();
        $rowVals = [];
        foreach ($cells as $cell) {
            $cellTextParts = [];
            foreach ($cell->getElements() as $celEl) {
                $t = trim(text_from_element($celEl));
                if ($t !== '') {
                    $cellTextParts[] = $t;
                }
            }
            $rowVals[] = md_escape_pipes(implode(' ', $cellTextParts));
        }
        $grid[] = $rowVals;
    }

    $colCount = 0;
    foreach ($grid as $r) {
        $colCount = max($colCount, count($r));
    }
    if ($colCount <= 0) {
        $out[] = '';
        return;
    }

    // Pad rows
    foreach ($grid as &$r) {
        while (count($r) < $colCount) {
            $r[] = '';
        }
    }
    unset($r);

    // Use first row as header if it has any content; otherwise create a blank header.
    $header = $grid[0];
    $hasHeaderText = false;
    foreach ($header as $v) {
        if (trim($v) !== '') {
            $hasHeaderText = true;
            break;
        }
    }
    if (!$hasHeaderText) {
        $header = array_fill(0, $colCount, ' ');
    }

    $out[] = '| ' . implode(' | ', $header) . ' |';
    $out[] = '| ' . implode(' | ', array_fill(0, $colCount, '---')) . ' |';

    for ($i = 1; $i < count($grid); $i++) {
        $out[] = '| ' . implode(' | ', $grid[$i]) . ' |';
    }
    $out[] = '';
}

/** @return list<mixed> */
function get_document_elements(object $phpWord): array
{
    $elements = [];
    foreach ($phpWord->getSections() as $section) {
        foreach ($section->getElements() as $el) {
            $elements[] = $el;
        }
        $elements[] = null; // section break spacer
    }
    return $elements;
}

$in = $argv[1] ?? null;
$outPath = $argv[2] ?? null;

if (!is_string($in) || trim($in) === '' || !is_string($outPath) || trim($outPath) === '') {
    fwrite(STDERR, "Usage: php scripts/docx_to_md.php \"input.docx\" \"output.md\"\n");
    exit(2);
}

$phpWord = IOFactory::load($in);
$out = [];

foreach (get_document_elements($phpWord) as $el) {
    if ($el === null) {
        $out[] = '';
        continue;
    }
    if ($el instanceof ListItem) {
        write_list_item($out, $el);
        continue;
    }
    if ($el instanceof Table) {
        write_table($out, $el);
        continue;
    }

    // Treat everything else as paragraph-ish content.
    write_paragraph($out, $el);
}

// Trim excessive trailing whitespace lines
while (count($out) > 0 && trim((string) end($out)) === '') {
    array_pop($out);
}
$md = implode("\n", $out) . "\n";

file_put_contents($outPath, $md);
fwrite(STDOUT, "Wrote Markdown to: {$outPath}\n");

