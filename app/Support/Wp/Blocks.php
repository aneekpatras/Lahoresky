<?php

namespace App\Support\Wp;

/**
 * Splits WordPress block content (post_content) into its top-level blocks and joins them back, losslessly:
 * join(split($c)) === $c for any input. Uses the delimiter regex of WordPress's WP_Block_Parser.
 *
 * Each part: ['name' => 'core/paragraph'|null (null = text outside blocks), 'attrs' => array, 'raw' => exact source text
 * of the block including its trailing whitespace].
 */
class Blocks
{
    private const TOKEN = '/<!--\s+(?P<closer>\/)?wp:(?P<namespace>[a-z][a-z0-9_-]*\/)?(?P<name>[a-z][a-z0-9_-]*)\s+'
        .'(?P<attrs>{(?:(?:[^}]+|}+(?=})|(?!}\s+\/?-->).)*+)?}\s+)?(?P<void>\/)?-->/s';

    /** @return list<array{name: ?string, attrs: array, raw: string}> */
    public static function split(string $content): array
    {
        $parts = [];
        $offset = 0;   // where the not-yet-assigned text starts
        $depth = 0;
        $start = 0;    // start of the current top-level block
        $current = null;
        preg_match_all(self::TOKEN, $content, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($tokens as $t) {
            [$text, $at] = $t[0];
            $name = ($t['namespace'][0] ?? '') !== '' ? $t['namespace'][0].$t['name'][0] : 'core/'.$t['name'][0];
            $closer = ($t['closer'][0] ?? '') === '/';
            $void = ($t['void'][0] ?? '') === '/';
            if ($depth === 0 && ! $closer) {
                if ($at > $offset) {
                    self::addText($parts, substr($content, $offset, $at - $offset));
                }
                $start = $at;
                $current = ['name' => $name, 'attrs' => json_decode(trim($t['attrs'][0] ?? '') ?: '{}', true) ?? []];
                if ($void) {
                    $parts[] = $current + ['raw' => $text];
                    $offset = $at + strlen($text);
                    continue;
                }
                $depth = 1;
                continue;
            }
            if ($void) {
                continue;
            }
            $depth += $closer ? -1 : 1;
            if ($depth === 0) {
                $end = $at + strlen($text);
                $parts[] = $current + ['raw' => substr($content, $start, $end - $start)];
                $offset = $end;
            }
        }
        if ($depth > 0) { // unclosed block: keep the rest as it is
            $offset = $start;
        }
        if ($offset < strlen($content)) {
            self::addText($parts, substr($content, $offset));
        }

        return $parts;
    }

    public static function join(array $parts): string
    {
        return implode('', array_column($parts, 'raw'));
    }

    /** Whitespace between blocks belongs to the block before it (so the editor shows no empty items). */
    private static function addText(array &$parts, string $text): void
    {
        $last = array_key_last($parts);
        if ($last !== null && trim($text) === '') {
            $parts[$last]['raw'] .= $text;

            return;
        }
        $parts[] = ['name' => null, 'attrs' => [], 'raw' => $text];
    }
}
