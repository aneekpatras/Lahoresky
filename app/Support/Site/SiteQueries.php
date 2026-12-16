<?php

namespace App\Support\Site;

use App\Models\Category;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The WordPress queries of the property, single and archive templates, on the Laravel tables. */
class SiteQueries
{
    private ?Collection $categories = null;

    public function postBySlug(string $type, string $slug): Post|Property|null
    {
        $model = $type === 'property' ? Property::class : Post::class;

        return $model::published()->where('slug', $slug)->first();
    }

    /**
     * property.php's WP_Query: 10 per page, date DESC, meta_query clauses ANDed, reproducing the template's quirks
     * ("floors" present and not '0' -> absint, so '' means floor 0; prices compare CAST(value AS SIGNED)).
     * A null column means the meta row was absent, which never matches (as with the old EXISTS join).
     *
     * @return array{0: Collection<int, Property>, 1: int} [properties on this page, total matches]
     */
    public function properties(array $get, int $page): array
    {
        $q = Property::published();
        foreach (['type', 'bedrooms'] as $key) {
            if (isset($get[$key]) && ! empty($get[$key])) {
                $q->where($key, trim(strip_tags((string) $get[$key])));
            }
        }
        if (isset($get['floors']) && $get['floors'] !== '0') {
            $q->where('floors', (string) abs((int) $get['floors']));
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $op) {
            if (isset($get[$key]) && is_numeric($get[$key])) {
                $q->whereNotNull('price')->whereRaw("CAST(price AS SIGNED) $op ?", [(string) (float) $get[$key]]);
            }
        }
        $total = (clone $q)->count();

        return [$q->latestFirst()->offset(($page - 1) * 10)->limit(10)->get(), $total];
    }

    /** get_post_class(): the given class string split on whitespace (empty parts kept, as WordPress does), then core classes. */
    public function postClass(Post|Property $post, string $extra = ''): string
    {
        $type = $post->wpPostType();
        $classes = $extra === '' ? [] : preg_split('#\s+#', $extra);
        array_push($classes, 'post-'.$post->wp_id, $type, 'type-'.$type, 'status-'.$post->status);
        if ($type === 'post') {
            $classes[] = 'format-standard';
        }
        if ($post->featured_media_id) {
            $classes[] = 'has-post-thumbnail';
        }
        $classes[] = 'hentry'; // WordPress adds hentry before the taxonomy term classes
        foreach ($post->categories as $t) { // the property type also uses the category taxonomy
            $classes[] = 'category-'.$t->slug;
        }
        if ($post instanceof Post) {
            foreach ($post->tags as $t) {
                $classes[] = 'tag-'.$t->slug;
            }
        }

        return implode(' ', array_unique($classes));
    }

    /** get_previous_post() / get_next_post(): same type, published, strictly older/newer date. */
    public function adjacent(Post|Property $post, bool $previous): Post|Property|null
    {
        return $post::published()->where('published_at', $previous ? '<' : '>', $post->published_at)
            ->orderBy('published_at', $previous ? 'desc' : 'asc')->orderBy('wp_id', $previous ? 'desc' : 'asc')->first();
    }

    /** All categories keyed by id (name order). */
    public function allCategories(): Collection
    {
        return $this->categories ??= Category::orderBy('name')->get()->keyBy('id');
    }

    /** get_categories() defaults: non-empty (or with a non-empty descendant), by name. */
    public function visibleCategories(): Collection
    {
        $all = $this->allCategories();
        $keep = [];
        foreach ($all as $term) {
            if ($term->count > 0) {
                for ($t = $term; $t; $t = $all[$t->parent_id] ?? null) {
                    $keep[$t->id] = true;
                }
            }
        }

        return $all->filter(fn ($t) => isset($keep[$t->id]))->values();
    }

    public function categoryUrl(Category $term): string
    {
        $all = $this->allCategories();
        $slugs = [];
        for ($t = $term; $t; $t = $all[$t->parent_id] ?? null) {
            array_unshift($slugs, $t->slug);
        }

        return wp_url('/category/'.implode('/', $slugs).'/');
    }

    /** Category by its full permalink path ("parent/child"); null when the path is not exact. */
    public function categoryByPath(string $path): ?Category
    {
        $slugs = explode('/', trim($path, '/'));
        $term = $this->allCategories()->firstWhere('slug', end($slugs));

        return $term && rtrim(parse_url($this->categoryUrl($term), PHP_URL_PATH), '/') === '/category/'.implode('/', $slugs) ? $term : null;
    }

    /** The category and all of its descendants (a "cat" query includes children): category ids. */
    public function categoryTree(Category $term): array
    {
        $all = $this->allCategories();
        $ids = [$term->id];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($all as $t) {
                if ((int) $t->parent_id === (int) $ids[$i]) {
                    $ids[] = (int) $t->id;
                }
            }
        }

        return $ids;
    }

    /** WordPress IDs of published posts in any of the given categories, newest first. */
    public function postWpIdsInCategories(array $categoryIds): Collection
    {
        return Post::published()
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds))
            ->latestFirst()->pluck('wp_id');
    }
}
