<?php

namespace App\Service\Template\Ai;

/**
 * Applies line-based edits. Line numbers (1-based) always refer to the ORIGINAL text.
 *
 * Each edit replaces lines start_line..end_line (inclusive) with new_text.
 *  - delete lines: new_text = ''
 *  - insert before line N: start_line = N, end_line = N - 1
 *  - append at the end: start_line = (line count + 1), end_line = line count
 */
class LineEditor
{
    /**
     * @param list<array{start_line: int, end_line: int, new_text: string}> $edits
     * @throws AiEditException
     */
    public static function apply(string $text, array $edits): string
    {
        $lines = $text === '' ? [] : explode("\n", $text);
        $count = count($lines);

        usort($edits, fn($a, $b) => $a['start_line'] <=> $b['start_line']);

        $previousEnd = 0;
        foreach ($edits as $edit) {
            $start = $edit['start_line'];
            $end = $edit['end_line'];

            if ($start < 1 || $start > $count + 1 || $end < $start - 1 || $end > $count) {
                throw new AiEditException("Line edit $start-$end is out of range (1-$count)");
            }
            if ($start <= $previousEnd) {
                throw new AiEditException("Line edit $start-$end overlaps another edit");
            }
            $previousEnd = max($end, $start - 1);
        }

        // bottom to top, so earlier line numbers stay valid
        foreach (array_reverse($edits) as $edit) {
            $replacement = $edit['new_text'] === '' ? [] : explode("\n", $edit['new_text']);
            array_splice($lines, $edit['start_line'] - 1, $edit['end_line'] - $edit['start_line'] + 1, $replacement);
        }

        return implode("\n", $lines);
    }

    public static function numbered(string $text): string
    {
        $out = [];
        foreach (explode("\n", $text) as $i => $line) {
            $out[] = ($i + 1) . '| ' . $line;
        }
        return implode("\n", $out);
    }
}
