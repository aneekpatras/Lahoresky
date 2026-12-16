<?php

namespace App\Support\Wp;

/**
 * the_excerpt() as rendered on the live site:
 * wp_trim_excerpt (blocks filtered like excerpt_remove_blocks, shortcodes stripped, 55 words)
 * + GeneratePress "read more" link, then wptexturize + wpautop.
 */
class Excerpt
{
    private const WORDS = 55;

    /** Blocks whose text WordPress keeps in excerpts (others, e.g. core/image, are dropped). */
    private const ALLOWED = ['freeform', 'heading', 'html', 'list', 'list-item', 'media-text', 'paragraph',
        'preformatted', 'pullquote', 'quote', 'table', 'verse', 'columns', 'column', 'group'];

    public static function render(object $post, string $permalink): string
    {
        // GeneratePress uses the_title_attribute() / get_the_title(): texturized, then esc_attr (no double-encoding).
        $title = Texturize::apply($post->post_title);
        $more = ' ... <a title="'.e($title, false).'" class="read-more" href="'.e($permalink)
            .'" aria-label="'.e('Read more about '.$title, false).'">Read more</a>';

        if (trim((string) $post->post_excerpt) !== '') {
            $text = $post->post_excerpt; // manual excerpts are not trimmed and get no "more" link
        } else {
            $text = self::removeBlocks((string) $post->post_content);
            $text = preg_replace('/\[(\[?)([\w-]+)(?![\w-])[^\]]*\](?:.*?\[\/\2\])?(\]?)/s', '', $text); // strip_shortcodes
            $text = str_replace(']]>', ']]&gt;', $text);
            $text = self::trimWords($text, self::WORDS, $more);
        }

        return '<p>'.Texturize::apply(trim($text)).'</p>'."\n";
    }

    private static function removeBlocks(string $content): string
    {
        if (! str_contains($content, '<!-- wp:')) {
            return $content;
        }
        $out = '';
        $pattern = '/<!--\s+(\/)?wp:([a-z][a-z0-9_-]*\/)?([a-z][a-z0-9_-]*)(\s+\{.*?\})?\s+(\/)?-->/s';
        $stack = []; // each entry: [name, allowed]
        $pos = 0;
        preg_match_all($pattern, $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($m as $tok) {
            $start = $tok[0][1];
            $chunk = substr($content, $pos, $start - $pos);
            if (self::keeping($stack)) {
                $out .= $chunk;
            }
            $pos = $start + strlen($tok[0][0]);
            $closing = $tok[1][0] === '/';
            $selfClosing = isset($tok[5]) && $tok[5][0] === '/';
            $ns = rtrim($tok[2][0] ?? '', '/');
            $name = $tok[3][0];
            $allowed = ($ns === '' || $ns === 'core') && in_array($name, self::ALLOWED, true);
            if ($closing) {
                array_pop($stack);
            } elseif (! $selfClosing) {
                $stack[] = $allowed;
            }
        }
        if (self::keeping($stack)) {
            $out .= substr($content, $pos);
        }

        return $out;
    }

    private static function keeping(array $stack): bool
    {
        return ! in_array(false, $stack, true);
    }

    /** wp_trim_words(): strip all tags, split on whitespace, keep N words, append $more when trimmed. */
    private static function trimWords(string $text, int $num, string $more): string
    {
        $text = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $text);
        $text = trim(strip_tags($text));
        $words = preg_split("/[\n\r\t ]+/", $text, $num + 1, PREG_SPLIT_NO_EMPTY);
        if (count($words) > $num) {
            array_pop($words);

            return implode(' ', $words).$more;
        }

        return implode(' ', $words);
    }
}
