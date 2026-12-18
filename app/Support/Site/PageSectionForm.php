<?php

namespace App\Support\Site;

use App\Models\PageSection;

/**
 * How a page section is shown in the admin form and stored back. An unchanged field keeps the stored value as it is,
 * so saving without changes leaves the data and the page byte-identical.
 */
class PageSectionForm
{
    public const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const THEME = '/wp-content/themes/generatepress_child/';

    /** The value as the editor sees it: plain text (entities decoded), HTML for rich text, a /path for local addresses. */
    public static function display(PageSection $s): string
    {
        $v = (string) $s->value;

        return match ($s->type) {
            'text', 'attr' => html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'url', 'image', 'video' => str_starts_with($v, PageSections::SITE) ? substr($v, strlen(PageSections::SITE)) : $v,
            default => $v,
        };
    }

    /** The value to store for what the editor submitted. */
    public static function store(PageSection $s, ?string $input): string
    {
        $input = str_replace("\r\n", "\n", (string) $input);
        if (trim($input) === trim(str_replace("\r\n", "\n", self::display($s)))) {
            return (string) $s->value;
        }
        $input = trim($input);

        return match ($s->type) {
            'text' => htmlspecialchars($input, ENT_NOQUOTES | ENT_HTML5, 'UTF-8'),
            'attr' => htmlspecialchars($input, ENT_COMPAT | ENT_HTML5, 'UTF-8'),
            'url', 'image' => self::localToken($input),
            default => $input,
        };
    }

    public static function localToken(string $url): string
    {
        $base = rtrim(url('/'), '/');
        if (str_starts_with($url, $base.'/') || $url === $base) {
            $url = substr($url, strlen($base)) ?: '/';
        }

        return preg_match('~^/(?!/)~', $url) ? PageSections::SITE.$url : $url;
    }

    /** Why a submitted value is refused (null = fine). */
    public static function problem(string $type, ?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return 'This field is required.';
        }

        return match ($type) {
            'text', 'attr' => PageSections::contactProblem($input),
            'rich' => PageSections::richProblem($input) ?? PageSections::contactProblem($input),
            'url' => self::linkProblem($input),
            'image' => self::imageProblem($input),
            'video' => preg_match('~^https://www\.youtube(-nocookie)?\.com/embed/[A-Za-z0-9_-]{11}(\?[A-Za-z0-9_=&;-]*)?$~', $input)
                ? null : 'Use a YouTube embed address: https://www.youtube.com/embed/VIDEO_ID',
            default => null,
        };
    }

    private static function linkProblem(string $input): ?string
    {
        if (preg_match('~^(tel|mailto):~i', $input)) {
            return 'Phone and email links come from the site configuration and cannot be set here.';
        }

        return PageSections::urlProblem(PageSections::resolve(self::localToken($input)));
    }

    /** Only images already on this site: the media library (Site → Media) or the theme's image folder. */
    public static function imageProblem(string $input): ?string
    {
        $token = self::localToken($input);
        $path = str_starts_with($token, PageSections::SITE) ? substr($token, strlen(PageSections::SITE)) : '';
        $path = (string) parse_url($path, PHP_URL_PATH);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $theme = str_starts_with($path, self::THEME);
        if ($path === '' || str_contains($path, '..') || ! ($theme || str_starts_with($path, '/wp-content/uploads/'))) {
            return 'Use an image from the media library (copy its address from Site → Media) or the theme folder.';
        }
        if (! in_array($ext, self::IMAGE_TYPES, true) && ! ($theme && $ext === 'svg')) {
            return 'Only JPEG, PNG, WebP or GIF images.';
        }
        $file = $theme ? public_path(ltrim($path, '/')) : rtrim(config('site.uploads.path'), '/\\').substr($path, strlen('/wp-content/uploads'));

        return is_file($file) ? null : 'There is no image at this address. Upload it in Site → Media first.';
    }
}
