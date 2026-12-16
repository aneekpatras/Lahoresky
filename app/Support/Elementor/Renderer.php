<?php

namespace App\Support\Elementor;

use App\Support\Site\SiteContent;

/**
 * Renders an Elementor page from its stored `_elementor_data` (read-only) with the same markup Elementor 4.3
 * prints on the live site. Supports the element types this site uses: container, heading, text-editor, image.
 * Unsupported widgets fail loudly instead of rendering something different.
 */
class Renderer
{
    /** Container settings Elementor exposes in data-settings ("frontend_available" controls) that this site uses. */
    private const CONTAINER_FRONTEND_KEYS = ['background_background', 'background_slideshow_gallery', 'shape_divider_top',
        'shape_divider_bottom', 'animation', 'animation_delay', 'sticky'];

    private int $imageCount = 0;

    public function __construct(private SiteContent $site) {}

    public static function usesElementor(SiteContent $site, int $postId): bool
    {
        return $site->pageByWpId($postId)?->elementor_edit_mode === 'builder';
    }

    /** Widget types present on the page, e.g. ['heading', 'image'] (decides which widget-*.css files load). */
    public function widgetTypes(int $postId): array
    {
        $types = [];
        $walk = function (array $els) use (&$walk, &$types) {
            foreach ($els as $el) {
                if (($el['elType'] ?? '') === 'widget') {
                    $types[$el['widgetType']] = true;
                }
                $walk($el['elements'] ?? []);
            }
        };
        $walk($this->data($postId));

        return array_keys($types);
    }

    public function render(int $postId): string
    {
        $this->imageCount = 0;
        $html = "\t\t<div data-elementor-type=\"wp-post\" data-elementor-id=\"$postId\" class=\"elementor elementor-$postId\">\n";
        foreach ($this->data($postId) as $el) {
            $html .= $this->element($el, true);
        }

        return $html."\t\t</div>\n\t\t";
    }

    private function data(int $postId): array
    {
        return json_decode((string) ($this->site->pageByWpId($postId)?->elementor_data ?? '[]'), true) ?: [];
    }

    private function element(array $el, bool $topLevel): string
    {
        return match ($el['elType']) {
            'container' => $this->container($el, $topLevel),
            'widget' => $this->widget($el),
            default => throw new \RuntimeException('Unsupported Elementor element: '.$el['elType']),
        };
    }

    private function container(array $el, bool $topLevel): string
    {
        $s = $el['settings'] ?? [];
        $boxed = ($s['content_width'] ?? 'boxed') === 'boxed';
        $classes = ['elementor-element', 'elementor-element-'.$el['id'], $boxed ? 'e-con-boxed' : 'e-con-full',
            ($s['container_type'] ?? 'flex') === 'grid' ? 'e-grid' : 'e-flex', 'e-con', $topLevel ? 'e-parent' : 'e-child'];
        $front = array_intersect_key($s, array_flip(self::CONTAINER_FRONTEND_KEYS));
        $attrs = ' data-id="'.e($el['id']).'" data-element_type="container" data-e-type="container"'
            .($front ? ' data-settings="'.e(json_encode($front, JSON_UNESCAPED_SLASHES)).'"' : '');

        $inner = '';
        foreach ($el['elements'] ?? [] as $child) {
            $inner .= $this->element($child, false);
        }
        if ($boxed) {
            $inner = "\t\t\t\t\t<div class=\"e-con-inner\">\n".$inner."\t\t\t\t\t</div>\n";
        }

        return "\t\t<div class=\"".implode(' ', $classes).'"'.$attrs.">\n".$inner."\t\t\t\t</div>\n";
    }

    private function widget(array $el): string
    {
        $s = $el['settings'] ?? [];
        $type = $el['widgetType'];
        $classes = ['elementor-element', 'elementor-element-'.$el['id']];
        if (! empty($s['_element_width'])) {
            $classes[] = 'elementor-widget__width-'.$s['_element_width'];
        }
        array_push($classes, 'elementor-widget', 'elementor-widget-'.$type);

        $content = match ($type) {
            'heading' => $this->heading($s),
            'text-editor' => "\t\t\t\t\t\t\t\t\t".($s['editor'] ?? '')."\t\t\t\t\t\t\t\t",
            'image' => $this->image($s),
            default => throw new \RuntimeException("Unsupported Elementor widget: $type"),
        };

        return "\t\t\t\t<div class=\"".implode(' ', $classes).'" data-id="'.e($el['id'])
            ."\" data-element_type=\"widget\" data-e-type=\"widget\" data-widget_type=\"$type.default\">\n"
            .$content."</div>\n";
    }

    private function heading(array $s): string
    {
        $tag = $s['header_size'] ?? 'h2';
        $title = $s['title'] ?? '';
        if (! empty($s['link']['url'])) {
            $title = '<a href="'.$this->escUrl($s['link']['url']).'"'.$this->linkAttrs($s['link']).'>'.$title.'</a>';
        }

        return "\t\t\t\t\t<$tag class=\"elementor-heading-title elementor-size-".($s['size'] ?? 'default')."\">$title</$tag>\t\t\t\t";
    }

    private function image(array $s): string
    {
        $id = (int) ($s['image']['id'] ?? 0);
        $size = $s['image_size'] ?? 'large';
        if ($size === 'custom') { // Elementor falls back to the original when no resized copy exists
            $size = 'full';
        }
        $extra = $this->imageCount++ === 0 ? ['fetchpriority' => 'high'] : ['loading' => 'lazy'];
        $img = $this->site->attachmentImageFor($id, $size, "attachment-$size size-$size wp-image-$id", $extra, true);

        $link = ($s['link_to'] ?? 'none') === 'custom' && ! empty($s['link']['url']) ? $s['link'] : null;
        $out = "\t\t\t\t\t\t\t\t\t\t\t\t\t\t\t\t";
        if ($link) {
            $out .= '<a href="'.$this->escUrl($link['url']).'"'.$this->linkAttrs($link).">\n\t\t\t\t\t\t\t".$img."\t\t\t\t\t\t\t\t</a>\n";
        } else {
            $out .= $img;
        }

        return $out."\t\t\t\t\t\t\t\t\t\t\t\t\t\t";
    }

    /** esc_url(): a URL without a scheme (e.g. "wisemarket.ae") gets "http://" prepended. */
    private function escUrl(string $url): string
    {
        if ($url !== '' && ! preg_match('~^([a-z][a-z0-9+.-]*:|/|#|\?)~i', $url)) {
            $url = 'http://'.$url;
        }

        return e($url);
    }

    private function linkAttrs(array $link): string
    {
        return (! empty($link['is_external']) ? ' target="_blank"' : '').(! empty($link['nofollow']) ? ' rel="nofollow"' : '');
    }
}
