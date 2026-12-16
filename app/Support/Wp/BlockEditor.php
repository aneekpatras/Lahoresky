<?php

namespace App\Support\Wp;

use App\Models\Media;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\RichEditor\RichEditorDocumentNormalizer;
use Tiptap\Editor;

/**
 * Converts WordPress block content (post_content) to the admin's block editor items (a Filament Builder) and back.
 *
 * Lossless by design: every item keeps the exact source text of its block ("raw"). On save, an item whose fields still
 * equal what was parsed from that source is written back byte for byte; only edited or new items are serialized, in
 * the markup WordPress's block editor writes. Blocks the editor has no fields for (gallery, buttons, shortcode,
 * table, or unusual variants) are "html" items edited as block markup and saved as typed.
 */
class BlockEditor
{
    public const TYPES = ['paragraph', 'heading', 'list', 'image', 'html'];

    /** @return list<array{type: string, data: array}> */
    public static function toItems(?string $content): array
    {
        $items = [];
        foreach (Blocks::split((string) $content) as $part) {
            $parsed = self::parse($part['raw']);
            $parsed['data']['raw'] = $part['raw'];
            $items[] = $parsed;
        }

        return $items;
    }

    public static function toContent(?array $items): string
    {
        $out = '';
        $lastWasRaw = true;
        foreach (array_values($items ?? []) as $item) {
            $type = (string) ($item['type'] ?? 'html');
            $data = (array) ($item['data'] ?? []);
            $raw = $data['raw'] ?? null;
            if (is_string($raw) && $raw !== '' && self::unchanged($type, $data, $raw)) {
                $out .= $raw;
                $lastWasRaw = true;

                continue;
            }
            $block = self::serialize($type, $data);
            if ($block === '') {
                continue;
            }
            // an edited block keeps the whitespace that followed it; new blocks are separated like WordPress does
            $trailing = is_string($raw) && preg_match('/\s*$/', $raw, $m) && $m[0] !== '' ? $m[0] : "\n\n";
            $out .= $block.$trailing;
            $lastWasRaw = false;
        }

        return $lastWasRaw ? $out : rtrim($out);
    }

    // ------------------------------------------------------------------ parsing

    /** @return array{type: string, data: array} */
    private static function parse(string $raw): array
    {
        $b = rtrim($raw);
        if (preg_match('~^<!-- wp:paragraph -->\n<p>(.*)</p>\n<!-- /wp:paragraph -->$~s', $b, $m) && ! str_contains($m[1], '<p')) {
            return ['type' => 'paragraph', 'data' => ['text' => '<p>'.$m[1].'</p>']];
        }
        // level 2 is written without attributes; any other level carries {"level":N} matching the tag
        if (preg_match('~^<!-- wp:heading(?: \{"level":([1-6])\})? -->\n<h([1-6]) class="wp-block-heading">(.*)</h\2>\n<!-- /wp:heading -->$~s', $b, $m)
            && ! str_contains($m[3], '<h')
            && ($m[1] === '' ? $m[2] === '2' : ($m[1] === $m[2] && $m[2] !== '2'))) {
            return ['type' => 'heading', 'data' => ['level' => (int) $m[2], 'text' => '<p>'.$m[3].'</p>']];
        }
        if (preg_match('~^<!-- wp:list( \{"ordered":true\})? -->\n<(ul|ol)( class="wp-block-list")?>(.*)</\2>\n<!-- /wp:list -->$~s', $b, $m)
            && ($m[1] !== '') === ($m[2] === 'ol')) {
            $items = preg_split('~(?<=<!-- /wp:list-item -->)\s*~', trim($m[4]), -1, PREG_SPLIT_NO_EMPTY);
            $lis = [];
            foreach ($items as $it) {
                if (! preg_match('~^<!-- wp:list-item -->\n<li>(.*)</li>\n<!-- /wp:list-item -->$~s', $it, $li) || preg_match('~<(ul|ol|li)\b~', $li[1])) {
                    $lis = null;
                    break;
                }
                $lis[] = '<li><p>'.$li[1].'</p></li>';
            }
            if ($lis) {
                return ['type' => 'list', 'data' => ['text' => '<'.$m[2].'>'.implode('', $lis).'</'.$m[2].'>']];
            }
        }
        if (preg_match('~^<!-- wp:image (\{[^\n]*\}) -->\n<figure class="wp-block-image size-([a-z0-9_-]+)"><img src="([^"]+)" alt="([^"]*)" class="wp-image-(\d+)"/></figure>\n<!-- /wp:image -->$~', $b, $m)) {
            $attrs = json_decode($m[1], true);
            $data = ['media' => (int) $m[5], 'size' => $m[2], 'alt' => html_entity_decode($m[4], ENT_QUOTES | ENT_HTML5)];
            // the stored src may carry another host (the live domain): compare paths only
            $path = fn (string $html) => preg_replace('~src="https?://[^/"]+~', 'src="', $html);
            if ($attrs === ['id' => (int) $m[5], 'sizeSlug' => $m[2], 'linkDestination' => 'none'] && $path(self::serialize('image', $data)) === $path($b)) {
                return ['type' => 'image', 'data' => $data];
            }
        }

        return ['type' => 'html', 'data' => ['html' => $b]];
    }

    private static function unchanged(string $type, array $data, string $raw): bool
    {
        $orig = self::parse($raw);
        if ($orig['type'] !== $type) {
            return false;
        }
        foreach ($orig['data'] as $key => $value) {
            $new = $data[$key] ?? null;
            // the editor sends rich fields back after one pass of its HTML serializer (not idempotent: compare once)
            $same = $key === 'text'
                ? in_array((string) $new, [(string) $value, self::normalize((string) $value), ...self::editorRoundTrips((string) $value)], true)
                : (string) $value === (string) $new;
            if (! $same) {
                return false;
            }
        }

        return true;
    }

    /** The rich editor's own HTML normalization (TipTap), so an untouched field compares equal to its source. */
    private static function normalize(string $html): string
    {
        try {
            return trim(RichContentRenderer::make($html)->toUnsafeHtml());
        } catch (\Throwable) {
            return trim($html);
        }
    }

    /**
     * What the form's rich editor gives back for an untouched field: Filament's RichEditorStateCast turns the HTML
     * into a TipTap document when the form is filled (set) and back into HTML when it is saved (get).
     */
    private static function editorRoundTrips(string $html): array
    {
        // Filament casts the state twice before saving (the HTML of the first pass is parsed again), so both count
        $once = self::editorRoundTrip($html);

        return [$once, self::editorRoundTrip($once)];
    }

    private static function editorRoundTrip(string $html): string
    {
        try {
            $normalizer = app(RichEditorDocumentNormalizer::class);
            $editor = fn (): Editor => app(Editor::class, ['configuration' => RichContentRenderer::make()->getTipTapPhpConfiguration()]);
            $document = $normalizer->setEditorContent($editor(), $html)->getDocument();

            return trim($normalizer->toHtml($normalizer->setEditorContent($editor(), $document)));
        } catch (\Throwable) {
            return trim($html);
        }
    }

    // ------------------------------------------------------------------ serializing (WordPress block editor markup)

    private static function serialize(string $type, array $data): string
    {
        switch ($type) {
            case 'paragraph':
                // one paragraph is kept even when empty (WordPress keeps empty paragraph blocks); several typed into
                // one item become separate paragraph blocks, empty ones dropped
                $single = self::single((string) ($data['text'] ?? ''));
                $paras = $single ?? array_filter(self::topLevel((string) ($data['text'] ?? ''), ['p']),
                    fn ($p) => trim(strip_tags($p['html'], '<img><br>')) !== '');

                return implode("\n\n", array_map(fn ($p) => "<!-- wp:paragraph -->\n<p>".$p['html']."</p>\n<!-- /wp:paragraph -->", $paras));
            case 'heading':
                $level = max(1, min(6, (int) ($data['level'] ?? 2)));
                $inner = implode(' ', array_column(self::single((string) ($data['text'] ?? '')) ?? self::topLevel((string) ($data['text'] ?? ''), ['p']), 'html'));
                if (trim(strip_tags($inner)) === '') {
                    return '';
                }

                return '<!-- wp:heading'.($level === 2 ? '' : ' {"level":'.$level.'}')." -->\n<h$level class=\"wp-block-heading\">$inner</h$level>\n<!-- /wp:heading -->";
            case 'list':
                $lists = self::topLevel((string) ($data['text'] ?? ''), ['ul', 'ol']);
                $out = [];
                foreach ($lists as $list) {
                    $lis = array_map(fn ($li) => "<!-- wp:list-item -->\n<li>".self::unwrapP($li['html'])."</li>\n<!-- /wp:list-item -->",
                        self::topLevel($list['html'], ['li']));
                    if ($lis) {
                        $tag = $list['tag'];
                        $out[] = '<!-- wp:list'.($tag === 'ol' ? ' {"ordered":true}' : '')." -->\n<$tag class=\"wp-block-list\">"
                            .implode("\n\n", $lis)."</$tag>\n<!-- /wp:list -->";
                    }
                }

                return implode("\n\n", $out);
            case 'image':
                $media = Media::where('wp_id', (int) ($data['media'] ?? 0))->first();
                if (! $media) {
                    return '';
                }
                $size = (string) ($data['size'] ?? 'large');
                $file = $media->file;
                foreach ($media->sizes ?? [] as $s) {
                    if ($s['name'] === $size) {
                        $file = dirname($media->file).'/'.$s['file'];
                    }
                }
                $attrs = json_encode(['id' => (int) $media->wp_id, 'sizeSlug' => $size, 'linkDestination' => 'none'], JSON_UNESCAPED_SLASHES);

                return "<!-- wp:image $attrs -->\n<figure class=\"wp-block-image size-$size\"><img src=\"".e(wp_url('/wp-content/uploads/'.$file))
                    .'" alt="'.e((string) ($data['alt'] ?? ''), false).'" class="wp-image-'.$media->wp_id."\"/></figure>\n<!-- /wp:image -->";
            default:
                return trim((string) ($data['html'] ?? ''));
        }
    }

    /** Top-level elements of an HTML fragment with the given tag names: [['tag' => 'p', 'html' => inner HTML], ...]. */
    private static function topLevel(string $html, array $tags): array
    {
        if (trim($html) === '') {
            return [];
        }
        $doc = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('root') ?? $doc->documentElement;
        $out = [];
        foreach ($root->childNodes as $node) {
            if ($node instanceof \DOMElement && in_array(strtolower($node->tagName), $tags, true)) {
                $inner = '';
                foreach ($node->childNodes as $child) {
                    $inner .= $doc->saveHTML($child);
                }
                $inner = str_replace("\u{00A0}", '&nbsp;', $inner); // WordPress writes no-break spaces as &nbsp;
                $out[] = ['tag' => strtolower($node->tagName), 'html' => $inner];
            } elseif ($node instanceof \DOMText && trim($node->textContent) !== '' && in_array('p', $tags, true)) {
                $out[] = ['tag' => 'p', 'html' => htmlspecialchars($node->textContent, ENT_NOQUOTES)];
            }
        }

        return $out;
    }

    /** One <p>…</p> without nested paragraphs: its inner HTML as is (no DOM round trip, entities stay untouched). */
    private static function single(string $html): ?array
    {
        return preg_match('~^\s*<p>((?:(?!</?p[\s>]).)*)</p>\s*$~s', $html, $m) ? [['tag' => 'p', 'html' => $m[1]]] : null;
    }

    private static function unwrapP(string $html): string
    {
        $ps = self::single($html) ?? self::topLevel($html, ['p']);

        return count($ps) === 1 ? $ps[0]['html'] : $html;
    }
}
