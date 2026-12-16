<?php

namespace App\Support\Wp;

/**
 * Port of the common rules of WordPress wptexturize(): curly quotes, apostrophes,
 * dashes, ellipsis, (c)/(r)/(tm) and dimension "x". Text inside HTML tags is left alone.
 * Covers what this site's titles/excerpts use; exotic cases (e.g. '99 year abbreviations
 * inside quotes) may differ from WordPress.
 */
class Texturize
{
    public static function apply(string $text): string
    {
        if ($text === '') {
            return $text;
        }
        $parts = preg_split('/(<[^>]*>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $skipDepth = 0;
        foreach ($parts as &$part) {
            if ($part[0] === '<') {
                if (preg_match('#^<(/?)(pre|code|kbd|style|script|tt)\b#i', $part, $m)) {
                    $skipDepth += $m[1] === '/' ? -1 : 1;
                }

                continue;
            }
            if ($skipDepth > 0) {
                continue;
            }
            $part = self::texturizeText($part);
        }

        return implode('', $parts);
    }

    private static function texturizeText(string $t): string
    {
        $static = [
            '---' => '&#8212;', ' -- ' => ' &#8212; ', '--' => '&#8211;', ' - ' => ' &#8211; ',
            '...' => '&#8230;', '``' => '&#8220;', "''" => '&#8221;',
            '(tm)' => '&#8482;', '(TM)' => '&#8482;', '(c)' => '&#169;', '(C)' => '&#169;', '(r)' => '&#174;', '(R)' => '&#174;',
        ];
        $t = strtr($t, $static);

        // apostrophes and single quotes
        $t = preg_replace("/'(\d\d)\b(?!')/", '&#8217;$1', $t);              // '99
        $t = preg_replace("/(?<=[\p{L}\p{N}.,!?;:)\]])'/u", '&#8217;', $t);    // closing / in-word apostrophe
        $t = preg_replace("/(?<=^|[\s(\[{\"-]|&nbsp;|\x{00A0})'/u", '&#8216;', $t); // opening
        $t = str_replace("'", '&#8217;', $t);

        // double quotes
        $t = preg_replace('/(?<=^|[\s(\[{-]|&nbsp;|\x{00A0})"(?!\s)/u', '&#8220;', $t);
        $t = str_replace('"', '&#8221;', $t);

        // 2x4 -> 2&#215;4
        $t = preg_replace('/\b(\d[\d.,]*)x(\d[\d.,]*)\b/', '$1&#215;$2', $t);

        return $t;
    }
}
