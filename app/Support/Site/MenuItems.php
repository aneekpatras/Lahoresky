<?php

namespace App\Support\Site;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Support\Facades\DB;

/**
 * Menu items as WordPress stores them (nav_menu_item posts): type/object/object ID say what an item links to,
 * parent_wp_id nests it, position is one menu-wide order (menu_order). The form edits a simpler "link to" choice.
 */
class MenuItems
{
    /** "Link to" choice => [type, object]. */
    public const KINDS = [
        'page' => ['post_type', 'page'],
        'post' => ['post_type', 'post'],
        'property' => ['post_type', 'property'],
        'category' => ['taxonomy', 'category'],
        'custom' => ['custom', 'custom'],
    ];

    public const KIND_LABELS = ['page' => 'Page', 'post' => 'Blog post', 'property' => 'Property', 'category' => 'Category', 'custom' => 'Custom link'];

    public static function kindOf(MenuItem $item): string
    {
        foreach (self::KINDS as $kind => [$type, $object]) {
            if ($item->type === $type && $item->object === $object) {
                return $kind;
            }
        }

        return 'custom';
    }

    /** Linkable objects for a kind: WordPress ID => title (published only; WordPress hides items of unpublished objects). */
    public static function objects(?string $kind): array
    {
        $model = ['page' => Page::class, 'post' => Post::class, 'property' => Property::class][$kind] ?? null;
        if ($model) {
            return $model::where('status', 'publish')->orderBy('title')->pluck('title', 'wp_id')
                ->map(fn ($t) => html_entity_decode((string) $t, ENT_QUOTES | ENT_HTML5))->all();
        }

        return $kind === 'category' ? Category::orderBy('name')->pluck('name', 'wp_id')->all() : [];
    }

    /** The items of a menu in menu order, with their depth (for the list and the parent choice). */
    public static function tree(Menu $menu): array
    {
        $items = $menu->items()->get()->keyBy('wp_id');
        $depth = function (MenuItem $item) use ($items): int {
            $d = 0;
            for ($p = $item->parent_wp_id, $guard = 0; $p && isset($items[$p]) && $guard < 20; $p = $items[$p]->parent_wp_id, $guard++) {
                $d++;
            }

            return $d;
        };

        return $items->map(fn (MenuItem $i) => ['item' => $i, 'depth' => $depth($i)])->values()->all();
    }

    /** WordPress IDs of an item and everything nested below it. */
    public static function subtree(MenuItem $item): array
    {
        $ids = [(int) $item->wp_id];
        for ($level = $ids; $level; ) {
            $level = MenuItem::where('menu_id', $item->menu_id)->whereIn('parent_wp_id', $level)
                ->whereNotIn('wp_id', $ids)->pluck('wp_id')->map(fn ($v) => (int) $v)->all();
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }

    /** Parent choices: top level or another item of the same menu that is not the item itself or below it. */
    public static function parentOptions(Menu $menu, ?MenuItem $item): array
    {
        $exclude = $item ? self::subtree($item) : [];
        $options = [0 => '— Top level —'];
        foreach (self::tree($menu) as ['item' => $i, 'depth' => $d]) {
            if (! in_array((int) $i->wp_id, $exclude, true)) {
                $options[(int) $i->wp_id] = str_repeat('— ', $d).self::label($i);
            }
        }

        return $options;
    }

    /** The text the menu shows: the item's own label, or the linked object's title. */
    public static function label(MenuItem $item): string
    {
        if ($item->title !== '') {
            return (string) $item->title;
        }
        $kind = self::kindOf($item);

        return (string) (self::objects($kind)[$item->object_wp_id] ?? '(missing)');
    }

    /** Form state for an item. */
    public static function fill(MenuItem $item, array $data): array
    {
        $data['kind'] = self::kindOf($item);
        $data['new_tab'] = $item->target === '_blank';
        $data['css_classes'] = implode(' ', array_filter((array) ($item->classes ?? []), fn ($c) => $c !== ''));

        return $data;
    }

    /** Stored values from the form ($item = null when creating). */
    public static function prepare(array $data, Menu $menu, ?MenuItem $item): array
    {
        $kind = $data['kind'] ?? 'custom';
        [$type, $object] = self::KINDS[$kind] ?? self::KINDS['custom'];
        $out = [
            'title' => (string) ($data['title'] ?? ''),
            'attr_title' => (string) ($data['attr_title'] ?? ''),
            'xfn' => (string) ($data['xfn'] ?? ''),
            'type' => $type,
            'object' => $object,
            'parent_wp_id' => (int) ($data['parent_wp_id'] ?? 0),
        ];
        // keep the stored target when the checkbox did not change ('' and '_blank' are what WordPress saves)
        $out['target'] = ! empty($data['new_tab']) ? '_blank' : ($item && $item->target !== '_blank' ? (string) $item->target : '');

        // CSS classes: WordPress stores a list ([""] when empty); keep the stored list when the text is unchanged
        $text = trim(preg_replace('/\s+/', ' ', (string) ($data['css_classes'] ?? '')));
        $stored = $item ? implode(' ', array_filter((array) ($item->classes ?? []), fn ($c) => $c !== '')) : null;
        $out['classes'] = ($item && $text === $stored) ? $item->classes
            : ($text === '' ? [''] : array_values(array_map(fn ($c) => preg_replace('/[^A-Za-z0-9_-]/', '', $c), explode(' ', $text))));

        $wpId = $item ? (int) $item->wp_id : WpIds::nextPostId();
        if ($kind === 'custom') {
            $out['url'] = trim((string) ($data['url'] ?? ''));
            $out['object_wp_id'] = $wpId; // WordPress points a custom link at itself
        } else {
            $out['url'] = $item && self::kindOf($item) === $kind ? (string) $item->url : '';
            $out['object_wp_id'] = (int) ($data['object_wp_id'] ?? 0);
        }
        if ($item === null) {
            $out['wp_id'] = $wpId;
            $out['menu_id'] = $menu->id;
            $out['status'] = 'publish';
            $out['position'] = 1 + (int) MenuItem::where('menu_id', $menu->id)->max('position');
        }
        // an item can't be nested under itself or below itself
        if ($item && in_array($out['parent_wp_id'], self::subtree($item), true)) {
            $out['parent_wp_id'] = (int) $item->parent_wp_id;
        }

        return $out;
    }

    /** Delete like WordPress: the item's children move up to its parent. */
    public static function delete(MenuItem $item): void
    {
        DB::transaction(function () use ($item) {
            MenuItem::where('menu_id', $item->menu_id)->where('parent_wp_id', $item->wp_id)
                ->get()->each(fn (MenuItem $c) => $c->update(['parent_wp_id' => $item->parent_wp_id]));
            $item->delete();
        });
    }
}
