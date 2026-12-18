<?php

namespace App\Support\Wp;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use App\Models\Tag;
use App\Support\Site\SiteContent;

/**
 * Reproduces wp_nav_menu() + Walker_Nav_Menu output exactly (classes, ids, whitespace),
 * because the theme CSS relies on it (e.g. ".custom-menu-class li:nth-child(4)", inline-block spacing).
 */
class MenuRenderer
{
    public function __construct(private SiteContent $site) {}

    /**
     * @param  array{menu_class?:string, container_id?:string}  $args
     */
    public function render(string $menuSlug, array $args, string $currentUrl): string
    {
        $items = $this->items($menuSlug);
        if ($items === []) {
            return '';
        }
        $this->markCurrent($items, $currentUrl);

        $children = [];
        foreach ($items as $item) {
            $children[$item->parent][] = $item;
        }

        $html = $this->walk($children, 0, 0);
        $menuClass = $args['menu_class'] ?? 'menu';
        $containerId = isset($args['container_id']) ? ' id="'.e($args['container_id']).'"' : '';

        return '<div'.$containerId.' class="menu-'.e($menuSlug).'-container"><ul id="menu-'.e($menuSlug).'" class="'.e($menuClass).'">'
            .$html.'</ul></div>';
    }

    private function walk(array $children, int $parentId, int $depth): string
    {
        $out = '';
        foreach ($children[$parentId] ?? [] as $item) {
            $indent = str_repeat("\t", $depth);
            $hasChildren = ! empty($children[$item->id]);
            $classes = $item->classes;
            if ($hasChildren) {
                $classes[] = 'menu-item-has-children';
            }
            $classes[] = 'menu-item-'.$item->id;

            $atts = '';
            if ($item->attr_title !== '') {
                $atts .= ' title="'.e($item->attr_title).'"';
            }
            if ($item->target !== '') {
                $atts .= ' target="'.e($item->target).'"';
            }
            if ($item->xfn !== '') {
                $atts .= ' rel="'.e($item->xfn).'"';
            }
            $atts .= ' href="'.e($item->url).'"';
            if ($item->current) {
                $atts .= ' aria-current="page"';
            }

            $out .= $indent.'<li id="menu-item-'.$item->id.'" class="'.e(implode(' ', array_filter($classes))).'">'
                .'<a'.$atts.'>'.Texturize::apply(e($item->title)).'</a>';
            if ($hasChildren) {
                $out .= "\n".$indent.'<ul class="sub-menu">'."\n";
                $out .= $this->walk($children, $item->id, $depth + 1);
                $out .= $indent.'</ul>'."\n";
            }
            $out .= '</li>'."\n";
        }

        return $out;
    }

    /** @return array<int, object> menu items ordered by menu_order, keyed by WordPress ID */
    private function items(string $menuSlug): array
    {
        $menu = Menu::where('slug', $menuSlug)->first();
        if (! $menu) {
            return [];
        }
        $frontId = $this->site->frontPageId();
        $items = [];
        foreach ($menu->items()->where('status', 'publish')->get() as $mi) {
            $type = $mi->type;
            $object = $mi->object;
            $objectId = (int) $mi->object_wp_id;
            $title = $mi->title;
            $url = $mi->url;

            if ($type === 'post_type') {
                $model = ['page' => Page::class, 'post' => Post::class, 'property' => Property::class][$object] ?? null;
                $obj = $model ? $model::where('wp_id', $objectId)->first() : null;
                if (! $obj || $obj->status !== 'publish') {
                    continue; // WordPress hides items whose object is missing/unpublished
                }
                $url = $this->site->permalink($obj->wp());
                $title = $title !== '' ? $title : $obj->title;
            } elseif ($type === 'taxonomy') {
                $term = ($object === 'post_tag' ? Tag::class : Category::class)::where('wp_id', $objectId)->first();
                // get_term_link(): a child category's address includes its parents (/category/parent/child/)
                $url = $term ? ($term instanceof Category ? app(\App\Support\Site\SiteQueries::class)->categoryUrl($term)
                    : url('/tag/'.$term->slug).'/') : $url;
                $title = $title !== '' ? $title : ($term->name ?? '');
            }

            $classes = $mi->classes ?? [];
            $classes[] = 'menu-item';
            $classes[] = 'menu-item-type-'.$type;
            $classes[] = 'menu-item-object-'.$object;
            if ($type === 'post_type' && $object === 'page' && $objectId === $frontId) {
                $classes[] = 'menu-item-home';
            }

            $items[$mi->wp_id] = (object) [
                'id' => (int) $mi->wp_id,
                'parent' => (int) $mi->parent_wp_id,
                'type' => $type, 'object' => $object, 'object_id' => $objectId,
                'title' => $title, 'url' => $url, 'attr_title' => $mi->attr_title,
                'target' => $mi->target, 'xfn' => $mi->xfn,
                'classes' => $classes, 'current' => false,
            ];
        }

        return $items;
    }

    /** current-menu-item / page_item / ancestor classes, as _wp_menu_item_classes_by_context() adds them. */
    private function markCurrent(array &$items, string $currentUrl): void
    {
        $norm = fn (string $u) => rtrim(strtok($u, '?#') ?: '', '/');
        $current = $norm($currentUrl);
        foreach ($items as $item) {
            if ($item->url === '#' || $norm($item->url) !== $current) {
                continue;
            }
            $item->current = true;
            $item->classes[] = 'current-menu-item';
            if ($item->type === 'post_type' && $item->object === 'page') {
                array_push($item->classes, 'page_item', 'page-item-'.$item->object_id, 'current_page_item');
            }
            $parentId = $item->parent;
            $direct = true;
            while ($parentId && isset($items[$parentId])) {
                $parent = $items[$parentId];
                $parent->classes[] = 'current-menu-ancestor';
                if ($direct) {
                    $parent->classes[] = 'current-menu-parent';
                }
                // WordPress adds current-{object}-ancestor/-parent only when the menu parent is a real
                // ancestor/post_parent of the queried post. No published content here has a parent.
                $direct = false;
                $parentId = $parent->parent;
            }
        }
    }
}
