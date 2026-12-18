<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Option;
use App\Models\Page;
use App\Models\Post;
use App\Models\Property;
use App\Models\Seo;
use App\Models\Slider;
use App\Models\Tag;
use App\Models\Testimonial;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Copies the WordPress data from the read-only `legacy` connection into the Laravel tables.
 * Re-runnable: rows are matched on wp_id (updated in place), rows that disappeared from WordPress are removed,
 * and pivot rows are rebuilt. Nothing is ever written to the legacy database.
 * Never copied: wp_options outside a small whitelist (no secrets/API keys/webhooks), users, comments, revisions,
 * email addresses (the import stops if one shows up in a copied field).
 */
class LegacyImport extends Command
{
    protected $signature = 'legacy:import {--only-new : Only add WordPress rows that are not here yet; never update or delete anything}';

    protected $description = 'Import the WordPress content from the legacy connection (idempotent; --only-new keeps every existing row and admin edit)';

    /** wp_options the site reads. Everything else (plugin settings, keys, webhooks, admin email) is left behind. */
    private const OPTIONS = ['blogname', 'blogdescription', 'date_format', 'time_format', 'page_on_front', 'page_for_posts',
        'show_on_front', 'site_logo', 'site_icon', 'facebook_link', 'instagram_link', 'youtube_link', 'linkedin_link',
        'pinterest_link', 'live_video', 'posts_per_page', 'permalink_structure', 'why_choose_page', 'category_base', 'tag_base',
        'gmt_offset', 'timezone_string', 'start_of_week', 'default_comment_status', 'thumbnail_size_w', 'thumbnail_size_h',
        'medium_size_w', 'medium_size_h', 'large_size_w', 'large_size_h', 'medium_large_size_w', 'medium_large_size_h'];

    private const STATUSES = ['publish', 'draft', 'private', 'future', 'pending'];

    private Connection $wp;

    /** @var array<int, array<string, string>> post_id => [meta_key => meta_value] (first row wins, like get_post_meta(..., true)) */
    private array $meta = [];

    /** @var array<int, int> attachment wp_id => media.id */
    private array $mediaIds = [];

    private array $counts = [];

    /** --only-new: insert missing rows only (by wp_id / option key / SEO path). Existing rows, links and edits stay. */
    private bool $onlyNew = false;

    /** @var array<string, list<int>> label => wp_ids inserted in this run (--only-new) */
    private array $created = [];

    public function handle(): int
    {
        $this->wp = DB::connection('legacy');
        $this->onlyNew = (bool) $this->option('only-new');
        $this->loadMeta();

        DB::transaction(function () {
            $this->importOptions();
            $this->importMedia();
            $this->importTerms();
            $this->importPages();
            $this->importPostsAndProperties();
            $this->importRelationships();
            $this->importMenus();
            $this->importSliders();
            $this->importTestimonials();
            $this->importSeo();
        });

        foreach ($this->counts as $what => $n) {
            $this->line(str_pad($what, 22).$n);
        }
        $this->info($this->onlyNew ? 'Import finished (only new rows added; nothing updated or deleted).' : 'Import finished.');

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- helpers

    private function loadMeta(): void
    {
        $this->wp->table('postmeta')->orderBy('meta_id')->select(['post_id', 'meta_key', 'meta_value'])
            ->chunk(2000, function ($rows) {
                foreach ($rows as $r) {
                    $this->meta[$r->post_id][$r->meta_key] ??= $r->meta_value;
                }
            });
    }

    private function metaOf(int $postId, string $key, mixed $default = ''): mixed
    {
        $v = $this->meta[$postId][$key] ?? null;

        return $v === null ? $default : $this->unserialize($v);
    }

    private function unserialize(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^(a|O|s|i|b|d):[0-9:]/', $value)) {
            $u = @unserialize($value, ['allowed_classes' => false]);
            if ($u !== false || $value === 'b:0;') {
                return $u;
            }
        }

        return $value;
    }

    /** Stops the import if a copied field holds an email address or a webhook URL (upload file names like "x@2x.png" are fine). */
    private function guard(mixed $value, string $where): mixed
    {
        $text = str_replace('\/', '/', is_scalar($value) ? (string) $value : json_encode($value)); // JSON-escaped slashes
        $text = preg_replace('~(?:https?:)?//[^\s"\']*?/wp-content/uploads/[^\s"\']*~i', '', $text); // upload URLs
        $text = preg_replace('~\b\d{4}/\d{2}/[^\s"\']+\.(?:png|jpe?g|webp|gif|svg|pdf|mp4)\b~i', '', $text); // upload paths
        if (preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/', $text)) {
            throw new \RuntimeException("Email address found in $where: not imported. Remove it at the source or move it to .env.");
        }
        if (preg_match('~https?://[^\s"\']*(?:hooks\.|webhook|script\.google\.com/macros|zapier\.com/hooks|hook\.[a-z0-9]+\.make\.com)~i', $text)) {
            throw new \RuntimeException("Webhook URL found in $where: not imported.");
        }

        return $value;
    }

    /** Upsert on wp_id, then delete rows whose wp_id is gone from WordPress. */
    private function sync(string $model, string $label, iterable $rows): Collection
    {
        if ($this->onlyNew) {
            return $this->addMissing($model, $label, $rows);
        }
        $seen = [];
        foreach ($rows as $attrs) {
            $wpId = $attrs['wp_id'];
            $model::updateOrCreate(['wp_id' => $wpId], $attrs);
            $seen[] = $wpId;
        }
        $model::whereNotIn('wp_id', $seen ?: [0])->delete();
        $this->counts[$label] = count($seen);

        return $model::whereIn('wp_id', $seen ?: [0])->pluck('id', 'wp_id');
    }

    /** --only-new: create rows whose wp_id is not here yet; a row whose slug is already taken is skipped and reported. */
    private function addMissing(string $model, string $label, iterable $rows): Collection
    {
        $existing = $model::pluck('wp_id')->flip();
        $seen = $new = [];
        foreach ($rows as $attrs) {
            $seen[] = $attrs['wp_id'];
            if ($existing->has($attrs['wp_id'])) {
                continue;
            }
            if (isset($attrs['slug']) && in_array($model, [Page::class, Post::class, Property::class, Category::class, Tag::class, Menu::class], true)
                && $model::where('slug', $attrs['slug'])->exists()) {
                $this->warn("skipped $label {$attrs['wp_id']}: the slug \"{$attrs['slug']}\" is already used here");
                continue;
            }
            $model::create($attrs);
            $new[] = $attrs['wp_id'];
        }
        $this->created[$label] = $new;
        $this->counts[$label.' added'] = count($new);

        return $model::whereIn('wp_id', $seen ?: [0])->pluck('id', 'wp_id');
    }

    private function postsOf(array|string $types, array $statuses = self::STATUSES): Collection
    {
        return $this->wp->table('posts')->whereIn('post_type', (array) $types)->whereIn('post_status', $statuses)
            ->orderBy('ID')->get();
    }

    private function base(object $p, string $label): array
    {
        return [
            'wp_id' => (int) $p->ID,
            'slug' => $p->post_name,
            'title' => $this->guard($p->post_title, "$label {$p->ID} title"),
            'content' => $this->guard($p->post_content, "$label {$p->ID} content"),
            'excerpt' => $this->guard($p->post_excerpt, "$label {$p->ID} excerpt"),
            'status' => $p->post_status,
            'comment_status' => $p->comment_status,
            'published_at' => $p->post_date,
            'modified_at' => $p->post_modified,
        ];
    }

    private function mediaId(mixed $wpId): ?int
    {
        return $this->mediaIds[(int) $wpId] ?? null;
    }

    // ---------------------------------------------------------------- tables

    private function importOptions(): void
    {
        $rows = $this->wp->table('options')->whereIn('option_name', self::OPTIONS)->pluck('option_value', 'option_name');
        if ($this->onlyNew) {
            $have = Option::pluck('key')->flip();
            $added = 0;
            foreach ($rows as $key => $value) {
                if (! $have->has($key)) {
                    Option::create(['key' => $key, 'value' => $this->guard($this->unserialize($value), "option $key")]);
                    $added++;
                }
            }
            $this->counts['options added'] = $added;

            return;
        }
        foreach ($rows as $key => $value) {
            Option::updateOrCreate(['key' => $key], ['value' => $this->guard($this->unserialize($value), "option $key")]);
        }
        Option::whereNotIn('key', $rows->keys()->all() ?: [''])->delete();
        $this->counts['options'] = $rows->count();
    }

    private function importMedia(): void
    {
        $rows = $this->postsOf('attachment', ['inherit', 'publish', 'private'])->map(function ($p) {
            $meta = $this->metaOf($p->ID, '_wp_attachment_metadata', []);
            $ok = is_array($meta) && ! empty($meta['file']);
            $sizes = [];
            foreach ($ok ? ($meta['sizes'] ?? []) : [] as $name => $s) {
                $sizes[] = ['name' => (string) $name, 'file' => $s['file'] ?? '', 'width' => (int) ($s['width'] ?? 0),
                    'height' => (int) ($s['height'] ?? 0), 'mime_type' => $s['mime-type'] ?? ''];
            }

            return [
                'wp_id' => (int) $p->ID,
                'file' => (string) $this->metaOf($p->ID, '_wp_attached_file', ''),
                'mime_type' => (string) $p->post_mime_type,
                'width' => $ok && isset($meta['width']) ? (int) $meta['width'] : null,
                'height' => $ok && isset($meta['height']) ? (int) $meta['height'] : null,
                'metadata_file' => $ok ? (string) $meta['file'] : null,
                'sizes' => $sizes, // image_meta (camera, credit, copyright) is deliberately not copied
                'alt' => $this->guard((string) $this->metaOf($p->ID, '_wp_attachment_image_alt', ''), "media {$p->ID} alt"),
                'title' => $p->post_title,
                'parent_wp_id' => (int) $p->post_parent,
                'uploaded_at' => $p->post_date,
            ];
        });
        $this->mediaIds = $this->sync(Media::class, 'media', $rows)->all();
    }

    private function importTerms(): void
    {
        foreach (['category' => Category::class, 'post_tag' => Tag::class] as $taxonomy => $model) {
            $terms = $this->wp->table('terms as t')->join('term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
                ->where('tt.taxonomy', $taxonomy)->orderBy('t.term_id')
                ->get(['t.term_id', 't.name', 't.slug', 'tt.description', 'tt.parent', 'tt.count']);
            $ids = $this->sync($model, $taxonomy === 'category' ? 'categories' : 'tags', $terms->map(fn ($t) => [
                'wp_id' => (int) $t->term_id,
                'name' => $this->guard($t->name, "$taxonomy {$t->term_id}"),
                'slug' => $t->slug,
                'description' => $this->guard((string) $t->description, "$taxonomy {$t->term_id} description"),
                'count' => (int) $t->count,
            ]));
            if ($taxonomy === 'category') {
                foreach ($terms as $t) {
                    if ($this->onlyNew && ! in_array((int) $t->term_id, $this->created['categories'] ?? [], true)) {
                        continue; // existing categories keep their parent (admin edits)
                    }
                    Category::where('wp_id', $t->term_id)->update(['parent_id' => $t->parent ? ($ids[$t->parent] ?? null) : null]);
                }
            }
        }
    }

    private function importPages(): void
    {
        $this->sync(Page::class, 'pages', $this->postsOf('page')->map(fn ($p) => $this->base($p, 'page') + [
            'template' => (string) $this->metaOf($p->ID, '_wp_page_template', ''),
            'menu_order' => (int) $p->menu_order,
            'parent_wp_id' => (int) $p->post_parent,
            'elementor_edit_mode' => $this->metaOf($p->ID, '_elementor_edit_mode', null),
            // raw string: Elementor settings order is printed in data-settings, so the JSON is not re-encoded
            'elementor_data' => $this->guard($this->meta[$p->ID]['_elementor_data'] ?? null, "page {$p->ID} elementor"),
        ]));
    }

    private function importPostsAndProperties(): void
    {
        $common = fn ($p) => [
            'featured_media_id' => $this->mediaId($this->metaOf($p->ID, '_thumbnail_id', 0)),
            'old_slugs' => $this->wp->table('postmeta')->where('post_id', $p->ID)->where('meta_key', '_wp_old_slug')
                ->orderBy('meta_id')->pluck('meta_value')->values()->all() ?: null,
        ];
        $dangling = 0;
        $check = function ($p) use (&$dangling) {
            $t = (int) $this->metaOf($p->ID, '_thumbnail_id', 0);
            if ($t && ! $this->mediaId($t)) {
                $dangling++;
            }
        };

        $this->sync(Post::class, 'posts', $this->postsOf('post')->each($check)->map(function ($p) use ($common) {
            $oembed = [];
            foreach ($this->meta[$p->ID] ?? [] as $k => $v) {
                if (preg_match('/^_oembed_([0-9a-f]{32})$/', $k, $m)) {
                    $oembed[$m[1]] = $v;
                }
            }

            return $this->base($p, 'post') + $common($p) + ['oembed_cache' => $oembed ?: null];
        }));

        $fields = ['type', 'bedrooms', 'floors', 'unit_size', 'price', 'address', 'project', 'logo_image_url', 'ads_image_url'];
        $this->sync(Property::class, 'properties', $this->postsOf('property')->each($check)->map(function ($p) use ($common, $fields) {
            $row = $this->base($p, 'property') + $common($p);
            foreach ($fields as $f) {
                $v = $this->meta[$p->ID][$f] ?? null; // null = meta row absent (a filter never matches it)
                $row[$f] = $v === null ? null : $this->guard($v, "property {$p->ID} $f");
            }

            return $row;
        }));
        $this->counts['thumbnails missing'] = $dangling;
    }

    private function importRelationships(): void
    {
        $owners = ['post' => Post::pluck('id', 'wp_id'), 'property' => Property::pluck('id', 'wp_id')];
        $terms = ['category' => Category::pluck('id', 'wp_id'), 'post_tag' => Tag::pluck('id', 'wp_id')];
        if ($this->onlyNew) {
            // links only for the posts/properties added in this run; existing links (and admin changes) stay
            $owners = ['post' => $owners['post']->only($this->created['posts'] ?? []),
                'property' => $owners['property']->only($this->created['properties'] ?? [])];
        } else {
            DB::table('categorizables')->delete();
            DB::table('taggables')->delete();
        }
        $rels = $this->wp->table('term_relationships as r')->join('term_taxonomy as tt', 'tt.term_taxonomy_id', '=', 'r.term_taxonomy_id')
            ->join('posts as p', 'p.ID', '=', 'r.object_id')->whereIn('tt.taxonomy', ['category', 'post_tag'])
            ->whereIn('p.post_type', ['post', 'property'])->get(['r.object_id', 'p.post_type', 'tt.taxonomy', 'tt.term_id']);
        $n = ['categorizables' => 0, 'taggables' => 0];
        foreach ($rels as $r) {
            $owner = $owners[$r->post_type][$r->object_id] ?? null;
            $term = $terms[$r->taxonomy][$r->term_id] ?? null;
            if (! $owner || ! $term) {
                continue;
            }
            [$table, $key, $morph] = $r->taxonomy === 'category'
                ? ['categorizables', 'category_id', 'categorizable'] : ['taggables', 'tag_id', 'taggable'];
            DB::table($table)->insertOrIgnore([$key => $term, $morph.'_type' => $r->post_type, $morph.'_id' => $owner]);
            $n[$table]++;
        }
        $this->counts += $n;
    }

    private function importMenus(): void
    {
        $menus = $this->wp->table('terms as t')->join('term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', 'nav_menu')->get(['t.term_id', 't.name', 't.slug', 'tt.term_taxonomy_id']);
        $menuIds = $this->sync(Menu::class, 'menus', $menus->map(fn ($m) => ['wp_id' => (int) $m->term_id, 'name' => $m->name, 'slug' => $m->slug]));

        $items = [];
        foreach ($menus as $m) {
            $posts = $this->wp->table('posts as p')->join('term_relationships as tr', 'tr.object_id', '=', 'p.ID')
                ->where('tr.term_taxonomy_id', $m->term_taxonomy_id)->where('p.post_type', 'nav_menu_item')
                ->orderBy('p.menu_order')->get(['p.*']);
            foreach ($posts as $p) {
                $classes = $this->metaOf($p->ID, '_menu_item_classes', []);
                $items[] = [
                    'wp_id' => (int) $p->ID,
                    'menu_id' => $menuIds[$m->term_id],
                    'parent_wp_id' => (int) $this->metaOf($p->ID, '_menu_item_menu_item_parent', 0),
                    'position' => (int) $p->menu_order,
                    'title' => $p->post_title,
                    'attr_title' => (string) $p->post_excerpt,
                    'type' => (string) $this->metaOf($p->ID, '_menu_item_type', ''),
                    'object' => (string) $this->metaOf($p->ID, '_menu_item_object', ''),
                    'object_wp_id' => (int) $this->metaOf($p->ID, '_menu_item_object_id', 0),
                    'url' => $this->guard((string) $this->metaOf($p->ID, '_menu_item_url', ''), "menu item {$p->ID}"),
                    'target' => (string) $this->metaOf($p->ID, '_menu_item_target', ''),
                    'xfn' => (string) $this->metaOf($p->ID, '_menu_item_xfn', ''),
                    'classes' => is_array($classes) ? array_values($classes) : [],
                    'status' => $p->post_status,
                ];
            }
        }
        $this->sync(MenuItem::class, 'menu items', $items);
    }

    private function importSliders(): void
    {
        $this->sync(Slider::class, 'sliders', $this->postsOf('slider')->map(fn ($p) => [
            'wp_id' => (int) $p->ID,
            'title' => $p->post_title,
            'page_key' => (string) $this->metaOf($p->ID, '_page', ''),
            'image_media_id' => $this->mediaId($this->metaOf($p->ID, '_image_id', 0)),
            'image_mobile_media_id' => $this->mediaId($this->metaOf($p->ID, '_image_id2', 0)),
            'link' => $this->guard((string) $this->metaOf($p->ID, '_image_link', ''), "slider {$p->ID} link"),
            'link_mobile' => $this->guard((string) $this->metaOf($p->ID, '_image_link2', ''), "slider {$p->ID} link"),
            'status' => $p->post_status,
            'published_at' => $p->post_date,
        ]));
    }

    private function importTestimonials(): void
    {
        $this->sync(Testimonial::class, 'testimonials', $this->postsOf('testimonials')->map(function ($p) {
            $d = $this->metaOf($p->ID, '_testimonial', []);

            return [
                'wp_id' => (int) $p->ID,
                'title' => $p->post_title,
                'content' => $this->guard($p->post_content, "testimonial {$p->ID}"),
                'client_name' => is_array($d) ? (string) ($d['client_name'] ?? '') : '',
                'designation' => is_array($d) ? (string) ($d['designation'] ?? '') : '',
                'status' => $p->post_status,
                'published_at' => $p->post_date,
            ];
        }));
    }

    /** One row per published URL. Overrides stay null (live prints the WordPress defaults); AIOSEO values are kept for Step 6. */
    private function importSeo(): void
    {
        $front = (int) (Option::where('key', 'page_on_front')->value('value') ?? 0);
        $rows = [];
        foreach ([[Page::class, 'page'], [Post::class, 'post'], [Property::class, 'property']] as [$model, $type]) {
            foreach ($model::where('status', 'publish')->get() as $m) {
                $path = match ($type) {
                    'page' => (int) $m->wp_id === $front ? '/' : '/'.$m->slug.'/',
                    'property' => '/property-item/'.$m->slug.'/',
                    default => '/'.$m->slug.'/',
                };
                $aioseo = [];
                foreach ($this->meta[$m->wp_id] ?? [] as $k => $v) {
                    if (str_starts_with($k, '_aioseo_') && trim((string) $v) !== '') {
                        $aioseo[substr($k, 8)] = $v; // may contain phone numbers in descriptions: content, not code
                    }
                }
                $rows[$path] ??= ['seoable_type' => $type, 'seoable_id' => $m->id, 'aioseo' => $aioseo ?: null];
            }
        }
        if ($this->onlyNew) {
            $have = Seo::pluck('path')->flip();
            $rows = array_filter($rows, fn ($path) => ! $have->has($path), ARRAY_FILTER_USE_KEY);
            foreach ($rows as $path => $attrs) {
                Seo::create(['path' => $path] + $attrs);
            }
            $this->counts['seo added'] = count($rows);

            return;
        }
        foreach ($rows as $path => $attrs) {
            Seo::updateOrCreate(['path' => $path], $attrs);
        }
        Seo::whereNotIn('path', array_keys($rows) ?: [''])->delete();
        $this->counts['seo'] = count($rows);
    }
}
