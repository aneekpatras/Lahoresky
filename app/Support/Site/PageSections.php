<?php

namespace App\Support\Site;

use App\Models\PageSection;

/**
 * The editable sections of one page view. Values are stored as they appear in the HTML (entities kept), so the
 * first fill from the views renders byte-identically; every value is still escaped for its context on output:
 *  - text:  element text. & < > escaped, existing entities kept (double_encode off). Quotes are harmless there.
 *  - attr:  text inside a double-quoted attribute (alt). Also escapes ".
 *  - rich:  a little inline HTML (strong, em, br, span, a…). Printed only if it passes RICH rules, else escaped.
 *  - url / image / video: an address. "{site}" at the start means this site's address. Printed with e().
 * A missing key prints '' (and is reported by the tests), never an error page.
 */
class PageSections
{
    public const SITE = '{site}';

    public const RICH_TAGS = ['strong', 'b', 'em', 'i', 'u', 'br', 'span', 'a', 'sup', 'sub', 'small'];

    public const RICH_ATTRS = ['class', 'style', 'href', 'target', 'rel', 'title', 'aria-level'];

    /** @var array<string, string>|null loaded on first use (most page views print no section) */
    private ?array $values;

    public function __construct(public readonly string $slug, ?array $values = null)
    {
        $this->values = $values;
    }

    private function values(): array
    {
        return $this->values ??= SiteCache::remember('sections:'.$this->slug,
            fn () => PageSection::where('page_slug', $this->slug)->pluck('value', 'key')->all());
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values());
    }

    public function raw(string $key): string
    {
        return (string) ($this->values()[$key] ?? '');
    }

    public function text(string $key): string
    {
        return htmlspecialchars($this->raw($key), ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', false);
    }

    public function attr(string $key): string
    {
        return htmlspecialchars($this->raw($key), ENT_COMPAT | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', false);
    }

    public function rich(string $key): string
    {
        $html = $this->raw($key);

        return self::richProblem($html) === null ? $html : $this->text($key);
    }

    public function url(string $key): string
    {
        $url = self::resolve($this->raw($key));

        return self::urlProblem($url) === null ? e($url) : '#';
    }

    /** "{site}/path" -> this site's address + path. */
    public static function resolve(string $value): string
    {
        return str_starts_with($value, self::SITE) ? rtrim(url('/'), '/').substr($value, strlen(self::SITE)) : $value;
    }

    /** Why an address is not allowed (null = fine): only this site, #anchors and http(s) addresses. */
    public static function urlProblem(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || preg_match('~[\s"\'<>\\\\]~', $url)) {
            return 'Enter an address without spaces or quotes.';
        }
        if (preg_match('~^(/(?!/)|#|https?://)~i', $url) !== 1 && ! str_starts_with($url, rtrim(url('/'), '/'))) {
            return 'Use /path, #anchor or a full https:// address.';
        }

        return null;
    }

    /** Why rich text is not allowed (null = fine). Tags and attributes from a short list; no scripts, events or url(). */
    public static function richProblem(string $html): ?string
    {
        $rest = preg_replace_callback('~<(/?)([a-zA-Z0-9]+)((?:\s+[a-zA-Z-]+(?:="[^"<>]*")?)*)\s*(/?)>~', function ($m) use (&$problem) {
            $tag = strtolower($m[2]);
            if (! in_array($tag, self::RICH_TAGS, true)) {
                $problem ??= 'The tag <'.$tag.'> is not allowed.';
            }
            preg_match_all('~([a-zA-Z-]+)(?:="([^"]*)")?~', $m[3], $attrs, PREG_SET_ORDER);
            foreach ($attrs as [, $name, $value]) {
                $name = strtolower($name);
                $value = html_entity_decode($value ?? '', ENT_QUOTES | ENT_HTML5);
                if (! in_array($name, self::RICH_ATTRS, true)) {
                    $problem ??= 'The attribute "'.$name.'" is not allowed.';
                } elseif ($name === 'href' && self::urlProblem($value) !== null) {
                    $problem ??= 'Link: '.self::urlProblem($value);
                } elseif ($name === 'style' && preg_match('~[()\\\\]|expression|javascript~i', $value)) {
                    $problem ??= 'This style is not allowed.';
                }
            }

            return '';
        }, $html);
        $problem ??= null;
        if ($problem === null && preg_match('~[<>]~', (string) $rest)) {
            $problem = 'Use &lt; and &gt; for the characters < and >, or an allowed tag.';
        }

        return $problem;
    }

    /** Contact data and tracking IDs belong in .env (config/site.php), never in page text. */
    public static function contactProblem(string $text): ?string
    {
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);
        if (preg_match('~[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}~', $plain)) {
            return 'Email addresses are not allowed here (they come from the site configuration).';
        }
        if (preg_match('~(?:\+|\b)\d[\d\s().-]{8,}\d~', $plain) && preg_match_all('~\d~', $plain) >= 10
            && preg_match('~(?:\+|\b)(?:\d[\s().-]?){10,}~', $plain)) {
            return 'Phone numbers are not allowed here (they come from the site configuration).';
        }
        if (preg_match('~\b(?:GTM-[A-Z0-9]{4,}|G-[A-Z0-9]{6,}|UA-\d{4,}-\d+|AW-\d{6,})\b~', $plain) || preg_match('~^(tel|mailto):~i', trim($plain))) {
            return 'Tracking IDs and tel:/mailto: links are not allowed here.';
        }

        return null;
    }
}
