<?php

namespace App\Http\Controllers;

use App\Support\Html\SafeHtml;
use App\Models\Post;
use App\Models\Property;
use App\Support\Site\SiteContent;
use App\Support\Site\SiteQueries;
use App\Support\Wp\Content;
use App\Support\Wp\Paginate;
use App\Support\Wp\Texturize;
use Illuminate\View\View;

/** Dynamic WordPress content: property list/single, blog single, category archives (Batch 5). */
class ContentController extends Controller
{
    private const SITE = ['wp-custom-logo', 'wp-embed-responsive', 'wp-theme-generatepress', 'wp-child-theme-generatepress_child',
        'right-sidebar', 'nav-float-right', 'separate-containers', 'header-aligned-left', 'dropdown-hover'];

    public function __construct(private SiteContent $site, private SiteQueries $q, private Content $content) {}

    /** /property/ and /property/page/{n}/ (property.php: a page template running its own WP_Query). */
    public function properties(int $page = 1): View
    {
        $pageRow = $this->site->pageBySlug('property');
        abort_unless($pageRow, 404);
        // the template reads $_GET: raw values, where an empty "floors=" still counts (Laravel would turn it into null)
        parse_str((string) request()->server('QUERY_STRING'), $get);
        [$rows, $total] = $this->q->properties($get, $page);
        $pages = (int) ceil($total / 10);
        abort_if($page > max(1, $pages), 404); // same rule as /blogs/page/N/
        request()->attributes->set('wpQueryOverridden', true);
        request()->attributes->set('menuCurrentUrl', wp_url('/property/'));

        $properties = $rows->values()->map(function (Property $p, $i) {
            $thumb = (int) ($p->featuredMedia?->wp_id ?? 0);
            $meta = [];
            foreach (['address', 'logo_image_url', 'bedrooms', 'floors', 'unit_size', 'price', 'project', 'ads_image_url'] as $k) {
                $meta[$k] = (string) $p->{$k};
            }

            return (object) [
                'url' => $this->site->permalink($p->wp()),
                'title' => SafeHtml::clean(Texturize::apply($p->title)),
                'post_class' => $this->q->postClass($p, 'osf-property-article column-item cut-artical '),
                'thumbnail' => $thumb ? $this->site->attachmentImageFor($thumb, 'full',
                    'attachment-maisonco-featured-image-large size-maisonco-featured-image-large wp-post-image',
                    $i === 0 ? ['fetchpriority' => 'high'] : ['loading' => 'lazy']) : '',
                'meta' => $meta,
            ];
        });

        $title = Texturize::apply(e($pageRow->title));

        return view('pages.property', [
            'pageTitle' => $title.($page > 1 ? ' &#8211; Page '.$page : '').' &#8211; '.e($this->site->option('blogname')),
            'canonical' => wp_url('/property/'),
            'shortlink' => wp_shortlink((int) $pageRow->wp_id),
            'bodyClass' => \App\Support\Wp\BodyClass::forPage((int) $pageRow->wp_id, 'property.php', paged: $page),
            'pageHeading' => $title,
            'properties' => $properties,
            'pagination' => Paginate::links($page, $pages, wp_url('/property/'), $get),
        ]);
    }

    /** /property-item/{slug}/ */
    public function property(string $slug): View
    {
        return $this->single($this->q->postBySlug('property', $slug));
    }

    /** /{slug}/ for blog posts (pages are routed first, so a page wins on a shared slug). */
    public function post(string $slug): View
    {
        return $this->single($this->q->postBySlug('post', $slug));
    }

    private function single(Post|Property|null $model): View
    {
        abort_unless($model, 404);
        $post = $model->wp();
        $url = $this->site->permalink($post);
        $thumb = (int) ($model->featuredMedia?->wp_id ?? 0);
        // the_title(): wptexturize on the raw title (then only "&" style escaping, no quote escaping)
        $title = e(Texturize::apply($post->post_title), false);
        request()->attributes->set('menuCurrentUrl', $url);
        $nav = [];
        foreach (['prev' => true, 'next' => false] as $key => $previous) {
            $a = $this->q->adjacent($model, $previous);
            $t = (int) ($a?->featuredMedia?->wp_id ?? 0);
            $nav[$key] = $a && $t ? (object) ['url' => $this->site->permalink($a->wp()),
                'thumb' => $this->site->attachmentImageSize($t, 'thumbnail', 'attachment-thumbnail size-thumbnail wp-post-image')] : null;
        }
        $type = $post->post_type;
        // the featured image already took fetchpriority, so content images are all lazy then
        $contentHtml = $this->content->render((string) $post->post_content, $thumb === 0, (int) $post->ID);
        $classes = array_merge(['wp-singular', $type.'-template-default', 'single', 'single-'.$type, 'postid-'.$post->ID],
            $type === 'post' ? ['single-format-standard'] : [], self::SITE, $thumb ? ['featured-image-active'] : [],
            ['elementor-default', 'elementor-kit-1927']);

        if ($post->comment_status === 'open') {
            \App\Support\Site\CommentGuard::formShown(request(), (int) $post->ID);
        }

        return view('pages.single', [
            'pageTitle' => $title.' &#8211; '.e($this->site->option('blogname')),
            'canonical' => $url,
            'shortlink' => wp_shortlink((int) $post->ID),
            'bodyClass' => implode(' ', $classes),
            'single' => (object) ['title' => $title,
                'thumbnail' => $thumb ? $this->site->attachmentImage($thumb, 'attachment-post-thumbnail size-post-thumbnail wp-post-image', ['fetchpriority' => 'high']) : ''],
            'contentHtml' => $contentHtml,
            'blockSupportCss' => $this->content->supportCss(),
            'blockVariationCss' => $this->content->variationCss(),
            'tagsHtml' => $model instanceof Post
                ? $model->tags->map(fn ($t) => '<span class="tagslink">'.$t->name.'</span>')->implode('') : '', // no link: /tag/… answers 410
            'prev' => $nav['prev'],
            'next' => $nav['next'],
            'commentPath' => parse_url($url, PHP_URL_PATH),
            'commentPostId' => (int) $post->ID,
            'commentsOpen' => $open = $post->comment_status === 'open',
            // approved comments only ('' when none, so the page is unchanged); comments.php shows when open or any exist
            'commentListHtml' => app(\App\Support\Site\CommentList::class)->render($model, $title, $open),
            'replyTo' => $open ? \App\Support\Site\CommentList::replyTarget($model, request()->query('replytocom')) : null,
            'categoryListHtml' => $this->q->visibleCategories()->map(fn ($c) => '<li><a href="'.e($this->q->categoryUrl($c)).'">'.$c->name.'</a></li>')->implode(''),
            'latestPerCategoryHtml' => $this->latestPerCategory(),
        ]);
    }

    /** single.php sidebar: for every listed category, its newest post (children included). */
    private function latestPerCategory(): string
    {
        $html = '';
        foreach ($this->q->visibleCategories() as $c) {
            $id = $this->q->postWpIdsInCategories($this->q->categoryTree($c))->first();
            if (! $id) {
                continue;
            }
            $p = $this->site->postCards(1, 0, [$id])->first();
            $html .= '<div class="latest-post-blog">'
                .($p->thumbnail_small !== '' ? '<a href="'.$p->url.'" class="thumbnail-wrapper"><div class="post-thumbnail-blog">'.$p->thumbnail_small.'</div></a>' : '')
                .'<div class="post-details"><a href="'.$p->url.'" class="post-title-blog">'.$p->title.'</a>'
                .'<span class="post-date-blog">'.$p->date_display.'</span></div></div>';
        }

        return $html;
    }

    /** /category/{path}/ and /category/{path}/page/{n}/ (archive.php, 10 per page). */
    public function category(string $path, int $page = 1): View
    {
        $term = $this->q->categoryByPath($path);
        abort_unless($term, 404);
        $ids = $this->q->postWpIdsInCategories($this->q->categoryTree($term));
        $pages = (int) ceil($ids->count() / 10);
        abort_if($page > max(1, $pages), 404);
        $base = $this->q->categoryUrl($term);
        request()->attributes->set('menuCurrentUrl', $base);
        $posts = $this->site->postCards(10, ($page - 1) * 10, $ids->all());

        return view('pages.archive', [
            'pageTitle' => $term->name.($page > 1 ? ' &#8211; Page '.$page : '').' &#8211; '.e($this->site->option('blogname')),
            // no canonical / shortlink: live prints neither on category archives
            'bodyClass' => implode(' ', array_merge(['archive', 'category', 'category-'.$term->slug, 'category-'.$term->wp_id],
                $page > 1 ? ['paged'] : [], array_slice(self::SITE, 0, 2), $page > 1 ? ['paged-'.$page, 'category-paged-'.$page] : [],
                array_slice(self::SITE, 2), ['elementor-default', 'elementor-kit-1927'])),
            'archiveTitle' => ' '.$term->name,
            'posts' => $posts,
            'pagination' => Paginate::links($page, $pages, $base),
        ]);
    }
}
