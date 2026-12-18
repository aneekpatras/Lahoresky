<?php

namespace App\Support\Site;

use App\Support\Html\SafeHtml;
use App\Models\Category;
use App\Models\Media;
use App\Models\Option;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slider;
use App\Models\Testimonial;
use App\Support\Wp\Excerpt;
use App\Support\Wp\Texturize;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Site data from the Laravel tables (Step 4). Same method names and output as the former read-only WordPress layer,
 * so the converted Blade views did not change. All "ID"s here are the original WordPress IDs (wp_id),
 * because they are printed in the HTML.
 */
class SiteContent
{
    private ?array $options = null;

    /** @var array<int, Page|null> */
    private array $pages = [];

    /** @var array<int, mixed> */
    private array $oembeds = [];

    /** @var array<int, Media>|null keyed by wp_id */
    private ?array $media = null;

    public function option(string $name, mixed $default = ''): mixed
    {
        $this->options ??= SiteCache::remember('options', fn () => Option::pluck('value', 'key')->all());

        return $this->options[$name] ?? $default;
    }

    public function frontPageId(): int
    {
        return (int) $this->option('page_on_front', 0);
    }

    /** get_permalink() for a WP-shaped post object (Model::wp()) under /%postname%/. */
    public function permalink(object $post): string
    {
        return match ($post->post_type) {
            'page' => (int) $post->ID === $this->frontPageId() ? url('/').'/' : url('/'.$post->post_name).'/',
            'property' => url('/property-item/'.$post->post_name).'/',
            default => url('/'.$post->post_name).'/',
        };
    }

    // ------------------------------------------------------------------ media

    public function media(int|string|null $wpId): ?Media
    {
        if ($this->media === null) {
            $this->media = Media::all()->keyBy('wp_id')->all();
        }

        return $wpId ? ($this->media[(int) $wpId] ?? null) : null;
    }

    private function metadata(int $wpId): array
    {
        return $this->media($wpId)?->metadata() ?? [];
    }

    private function alt(int $wpId): string
    {
        return (string) ($this->media($wpId)?->alt ?? '');
    }

    public function attachmentUrl(int|string|null $id): string
    {
        return $this->media($id)?->url() ?? '';
    }

    public function attachmentImage(int $id, string $class, array $extra = []): string
    {
        return $this->attachmentImageFor($id, 'full', $class, $extra);
    }

    /**
     * wp_get_attachment_image($id, $size) incl. wp_calculate_image_srcset(): the displayed file first, then every
     * other size (and the original) whose ratio matches, <= 2048px wide, unique widths, in metadata order.
     * $contentFiltered = markup after wp_filter_content_tags() (Elementor widgets): loading/fetchpriority and
     * decoding move to the front.
     */
    public function attachmentImageFor(int $id, string $size, string $class, array $extra = [], bool $contentFiltered = false): string
    {
        $meta = $this->metadata($id);
        if (empty($meta['file'])) {
            return '';
        }
        $dir = dirname(url('/wp-content/uploads/'.$meta['file']));
        $full = ['width' => (int) $meta['width'], 'height' => (int) $meta['height'], 'file' => basename($meta['file'])];
        $shown = $size !== 'full' && isset($meta['sizes'][$size]) ? $meta['sizes'][$size] : $full;
        $w = (int) $shown['width'];
        $h = (int) $shown['height'];
        $src = "$dir/{$shown['file']}";

        $sources = [$w => "$src {$w}w"];
        foreach (array_merge(array_values($meta['sizes']), [$full]) as $cand) {
            $cw = (int) $cand['width'];
            $ch = (int) $cand['height'];
            if ($cw > 2048 || isset($sources[$cw]) || ! $this->ratioMatches($w, $h, $cw, $ch)) {
                continue;
            }
            $sources[$cw] = "$dir/{$cand['file']} {$cw}w";
        }

        $alt = e($this->alt($id));
        $lead = '';
        foreach (['fetchpriority', 'loading'] as $first) {
            if (isset($extra[$first])) {
                $lead .= " $first=\"".e($extra[$first]).'"';
            }
        }
        $core = " width=\"$w\" height=\"$h\" src=\"".e($src).'" class="'.e($class).'" alt="'.$alt.'"';
        $html = $contentFiltered ? '<img'.$lead.' decoding="async"'.$core : '<img'.$lead.$core.' decoding="async"';
        if (count($sources) > 1) {
            $html .= ' srcset="'.e(implode(', ', $sources)).'" sizes="(max-width: '.$w.'px) 100vw, '.$w.'px"';
        }

        return $html.' />';
    }

    /** wp_get_attachment_image() for an intermediate size whose ratio matches no other size (no srcset), e.g. 150x150. */
    public function attachmentImageSize(int $id, string $size, string $class): string
    {
        $meta = $this->metadata($id);
        $sized = $meta['sizes'][$size] ?? null;
        if (! isset($meta['file']) || ! $sized) {
            return $this->attachmentImage($id, $class);
        }
        $src = url('/wp-content/uploads/'.(dirname($meta['file']) === '.' ? '' : dirname($meta['file']).'/').$sized['file']);

        return '<img width="'.(int) $sized['width'].'" height="'.(int) $sized['height'].'" src="'.e($src).'" class="'.e($class)
            .'" alt="'.e($this->alt($id)).'" decoding="async" />';
    }

    /** Name of the attachment size whose file is $file ("full" for the original). */
    public function sizeForFile(int $id, string $file): string
    {
        foreach ($this->metadata($id)['sizes'] ?? [] as $name => $size) {
            if (($size['file'] ?? '') === $file) {
                return (string) $name;
            }
        }

        return 'full';
    }

    /** wp_image_matches_ratio(): sizes match when constraining the larger to the smaller is within 1px. */
    private function ratioMatches(int $w1, int $h1, int $w2, int $h2): bool
    {
        [$bw, $bh, $sw, $sh] = $w1 >= $w2 ? [$w1, $h1, $w2, $h2] : [$w2, $h2, $w1, $h1];
        if ($bw === 0 || $bh === 0) {
            return false;
        }

        return abs((int) round($bh * $sw / $bw) - $sh) <= 1;
    }

    /** the_custom_logo() markup. */
    public function customLogo(bool $isFrontPage): string
    {
        $id = (int) ($this->option('site_logo') ?: 0);
        $meta = $id ? $this->metadata($id) : [];
        if (! $id || empty($meta['file'])) {
            return '';
        }

        return '<a href="'.e(url('/').'/').'" class="custom-logo-link" rel="home"'.($isFrontPage ? ' aria-current="page"' : '').'>'
            .'<img width="'.(int) $meta['width'].'" height="'.(int) $meta['height'].'" src="'.e($this->attachmentUrl($id))
            .'" class="custom-logo" alt="'.e($this->alt($id)).'" decoding="async" /></a>';
    }

    // ------------------------------------------------------------- taxonomy

    /** get_categories() defaults (non-empty or with a non-empty descendant, by name), keyed by wp_id. */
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

    /** All categories keyed by id, in name order (wp_get_object_terms / get_terms default). */
    public function allCategories(): Collection
    {
        return SiteCache::categories();
    }

    /** get_category_link(): /category/parent/child/ */
    public function categoryUrl(Category $term): string
    {
        $all = $this->allCategories();
        $slugs = [];
        for ($t = $term; $t; $t = $all[$t->parent_id] ?? null) {
            array_unshift($slugs, $t->slug);
        }

        return wp_url('/category/'.implode('/', $slugs).'/');
    }

    /** The categories widget list as the theme echoes it: <li><a href="/category/slug/">Name</a></li>... */
    public function categoryListHtml(): string
    {
        return $this->visibleCategories()->map(fn ($c) => '<li><a href="'.e($this->categoryUrl($c)).'">'.$c->name.'</a></li>')->implode('');
    }

    // ------------------------------------------------------------- content

    /** Any page (any status) by WordPress ID, cached for the request. */
    public function pageByWpId(int $wpId): ?Page
    {
        return $this->pages[$wpId] ??= Page::where('wp_id', $wpId)->first();
    }

    /** A cached oEmbed response of a post (_oembed_{md5} meta), '' when none. */
    public function oembed(int $postWpId, string $md5): string
    {
        $cache = $this->oembeds[$postWpId] ??= (Post::where('wp_id', $postWpId)->value('oembed_cache') ?? '[]');

        return (string) ((is_array($cache) ? $cache : json_decode($cache, true) ?? [])[$md5] ?? '');
    }

    public function pageBySlug(string $slug): ?Page
    {
        return Page::published()->where('slug', $slug)->first();
    }

    /** Slider posts for a page key ('home' | 'construction'), newest first, max 10 (WP_Query default). */
    public function sliders(string $pageKey): Collection
    {
        return Slider::where('status', 'publish')->where('page_key', $pageKey)
            ->orderByDesc('published_at')->limit(10)->get()
            ->map(fn (Slider $s) => (object) [
                'image' => $s->image?->url() ?? '',
                'image_mobile' => $s->imageMobile?->url() ?? '',
                'link' => $s->link,
                'link_mobile' => $s->link_mobile,
            ]);
    }

    public function testimonials(): Collection
    {
        return Testimonial::where('status', 'publish')->orderByDesc('published_at')->limit(10)->get()
            ->map(fn (Testimonial $t) => (object) [
                'content' => $t->content, // get_the_content(): raw, unfiltered
                'client_name' => $t->client_name,
                'designation' => $t->designation,
            ]);
    }

    /** Latest published posts, as on the live home page (no sticky posts exist). */
    public function latestPosts(int $limit): Collection
    {
        return $this->postCards($limit);
    }

    public function publishedPostCount(): int
    {
        return Post::published()->count();
    }

    /** Published posts, newest first (WP_Query defaults), as card data. First card gets fetchpriority="high". */
    public function postCards(int $limit, int $offset = 0, ?array $onlyWpIds = null): Collection
    {
        return Post::published()
            ->when($onlyWpIds !== null, fn ($q) => $q->whereIn('wp_id', $onlyWpIds ?: [0]))
            ->latestFirst()->offset($offset)->limit($limit)->get()
            ->values()
            ->map(function (Post $post, $i) {
                $p = $post->wp();
                $url = $this->permalink($p);
                $thumb = (int) ($post->featuredMedia?->wp_id ?? 0);

                return (object) [
                    'url' => $url,
                    'title' => SafeHtml::clean(Texturize::apply($p->post_title)),
                    'title_raw' => $p->post_title,
                    'thumbnail' => $thumb ? $this->attachmentImage($thumb, 'attachment-post-thumbnail size-post-thumbnail wp-post-image',
                        $i === 0 ? ['fetchpriority' => 'high'] : []) : '',
                    'thumbnail_small' => $thumb ? $this->attachmentImageSize($thumb, 'thumbnail', 'attachment-thumbnail size-thumbnail wp-post-image') : '',
                    'thumbnail_url' => $thumb ? $this->attachmentUrl($thumb) : '',
                    'excerpt_html' => SafeHtml::clean(Excerpt::render($p, $url)),
                    'date_card' => Carbon::parse($p->post_date)->format('F d,Y'),
                    'date_display' => Carbon::parse($p->post_date)->format((string) $this->option('date_format', 'F j, Y')),
                    'date' => $p->post_date,
                ];
            });
    }
}
