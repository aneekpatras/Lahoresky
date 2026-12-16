<?php

namespace App\Support\Wp;

/**
 * body_class() output of the live site. The theme/Elementor kit CSS keys off these classes
 * (e.g. ".elementor-kit-1927"), so they are reproduced verbatim.
 */
class BodyClass
{
    /** Classes present on every page of the live site, in WordPress order (after the context classes). */
    private const SITE = ['wp-custom-logo', 'wp-embed-responsive', 'wp-theme-generatepress', 'wp-child-theme-generatepress_child',
        'right-sidebar', 'nav-float-right', 'separate-containers', 'header-aligned-left', 'dropdown-hover',
        'elementor-default', 'elementor-kit-1927'];

    /** Page using a custom template, e.g. ('frontpage.php', 6, isFront: true). */
    public static function forPage(int $pageId, ?string $templateFile, bool $isFront = false, bool $elementorPage = false, int $paged = 1, ?string $elementorTemplate = null): string
    {
        $classes = $paged > 1 ? ['paged'] : [];
        if ($isFront) {
            $classes[] = 'home';
        }
        $classes[] = 'wp-singular';
        if ($templateFile && $templateFile !== 'default') {
            $slug = str_replace('.', '-', basename($templateFile));
            // body_class() de-duplicates: "elementor_header_footer" (no .php) yields one class, not two
            array_push($classes, 'page-template', ...array_unique(['page-template-'.pathinfo($templateFile, PATHINFO_FILENAME), 'page-template-'.$slug]));
        } else {
            $classes[] = 'page-template-default';
        }
        array_push($classes, 'page', 'page-id-'.$pageId);
        $site = self::SITE;
        if ($paged > 1) { // WordPress inserts these right after wp-embed-responsive
            array_splice($site, 2, 0, ['paged-'.$paged, 'page-paged-'.$paged]);
        }
        if ($elementorTemplate) { // e.g. "full-width" for the elementor_header_footer template, printed before the kit class
            array_splice($site, array_search('elementor-kit-1927', $site, true), 0, ['elementor-template-'.$elementorTemplate]);
        }
        $classes = array_merge($classes, $site);
        if ($elementorPage) {
            array_push($classes, 'elementor-page', 'elementor-page-'.$pageId);
        }

        return implode(' ', $classes);
    }
}
