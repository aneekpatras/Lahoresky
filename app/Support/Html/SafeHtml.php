<?php

namespace App\Support\Html;

/**
 * Output filter for HTML that admins can edit (post/property content, titles, excerpts): removes what can run script.
 *
 * The HTML is parsed with PHP's HTML5 parser (Dom\HTMLDocument, the same parsing rules as browsers). When nothing
 * dangerous is found, the input is returned byte for byte, so existing pages do not change at all. Otherwise the
 * dangerous parts are removed and the parsed fragment is serialized again.
 *
 * Removed: script and style elements, frames except https embeds from YouTube/Vimeo/Google Maps, plugins (object,
 * embed, applet), base/meta/link, forms, templates, noscript (browsers parse it differently from PHP), elements
 * with invalid names; every on* event attribute, srcdoc and formaction;
 * javascript:/vbscript:/data: URLs (data:image/ is kept for images), and CSS with expression() or script URLs.
 */
class SafeHtml
{
    private const REMOVE_ELEMENTS = ['script', 'style', 'frame', 'frameset', 'object', 'embed', 'applet', 'base', 'meta', 'link',
        'template', 'form', 'noscript', 'noembed', 'noframes', 'xmp', 'plaintext', 'portal'];

    private const URL_ATTRIBUTES = ['href', 'src', 'action', 'formaction', 'data', 'poster', 'background', 'cite',
        'longdesc', 'lowsrc', 'dynsrc', 'ping', 'srcset', 'imagesrcset', 'codebase', 'manifest', 'xlink:href', 'to', 'from', 'values'];

    /** https iframe embeds that stay (oEmbed video and maps). */
    private const IFRAME_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com',
        'www.google.com', 'maps.google.com'];

    public static function clean(string $html): string
    {
        if ($html === '' || ! preg_match('/[<&]/', $html)) {
            return $html;
        }
        [$dirty, $out] = self::pass($html);
        if (! $dirty) {
            return $html;
        }
        // Serializing and parsing again can change markup (mutation XSS): repeat until a pass finds nothing.
        for ($i = 0; $i < 3; $i++) {
            [$dirty, $next] = self::pass($out);
            if (! $dirty) {
                return $out;
            }
            $out = $next;
        }

        return e(strip_tags($out)); // never stable: plain text only
    }

    /** @return array{0: bool, 1: string} whether something was removed, and the serialized result */
    private static function pass(string $html): array
    {
        $doc = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><html><head></head><body>'.$html.'</body></html>',
            LIBXML_NOERROR);
        $body = $doc->body;
        if ($body === null) {
            return [true, ''];
        }

        $dirty = false;
        foreach (iterator_to_array($body->getElementsByTagName('*')) as $el) {
            if (! $el->isConnected) {
                continue; // inside an element removed earlier
            }
            $name = strtolower($el->localName);
            if (in_array($name, self::REMOVE_ELEMENTS, true) || ($name === 'iframe' && ! self::allowedIframe($el))
                || ! preg_match('/^[a-z][a-z0-9-]*$/', $name)) { // also junk such as "scr<script"
                $el->remove();
                $dirty = true;

                continue;
            }
            foreach (iterator_to_array($el->attributes) as $attr) {
                if (self::dangerousAttribute($name, strtolower($attr->name), $attr->value)) {
                    $el->removeAttributeNode($attr);
                    $dirty = true;
                }
            }
        }

        return [$dirty, $body->innerHTML];
    }

    private static function dangerousAttribute(string $element, string $name, string $value): bool
    {
        $local = str_contains($name, ':') ? substr($name, strrpos($name, ':') + 1) : $name;
        if (str_starts_with($local, 'on') || $local === 'srcdoc' || $name === 'formaction') {
            return true;
        }
        if ($local === 'style') {
            $css = self::squash(html_entity_decode($value, ENT_QUOTES | ENT_HTML5));

            return (bool) preg_match('/expression\(|javascript:|vbscript:|livescript:|behavior:|-moz-binding|@import|url\(["\']?data:(?!image\/)/', $css);
        }
        if (in_array($name, self::URL_ATTRIBUTES, true) || in_array($local, self::URL_ATTRIBUTES, true)) {
            $urls = in_array($local, ['srcset', 'imagesrcset'], true)
                ? array_map(fn ($c) => preg_split('/\s+/', trim($c))[0] ?? '', explode(',', $value))
                : [$value];
            foreach ($urls as $url) {
                if (self::dangerousUrl($element, $local, $url)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function dangerousUrl(string $element, string $attribute, string $url): bool
    {
        $u = self::squash($url);
        if (preg_match('/^(javascript|vbscript|livescript|mocha):/', $u)) {
            return true;
        }
        if (str_starts_with($u, 'data:')) {
            // images may use data:image/… in img/source src(set); everything else (HTML, SVG documents) may not
            return ! (in_array($element, ['img', 'source'], true) && in_array($attribute, ['src', 'srcset'], true)
                && str_starts_with($u, 'data:image/'));
        }

        return false;
    }

    /** Lowercase, without whitespace and control characters (browsers ignore them inside a URL scheme). */
    private static function squash(string $value): string
    {
        return strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', $value));
    }

    private static function allowedIframe(\Dom\Element $el): bool
    {
        $parts = parse_url(trim((string) $el->getAttribute('src')));
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        if (in_array($host, ['www.google.com', 'maps.google.com'], true)) {
            return str_starts_with($parts['path'] ?? '', '/maps'); // Google Maps embeds only
        }

        return in_array($host, self::IFRAME_HOSTS, true);
    }
}
