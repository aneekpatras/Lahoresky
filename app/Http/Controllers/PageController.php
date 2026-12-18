<?php

namespace App\Http\Controllers;

use App\Support\Elementor\Renderer;
use App\Support\Site\SiteContent;
use App\Support\Wp\BodyClass;
use App\Support\Wp\Content;
use App\Support\Wp\Paginate;
use App\Support\Wp\Texturize;
use Illuminate\View\View;

/** Pages with a custom theme template (page-{template}.php -> pages/{view}). */
class PageController extends Controller
{
    /** Page slugs routed to this controller at /{slug}/ (routes/web.php; also listed in the sitemap). */
    public const SLUGS = [
        'about-us', 'contact-us', 'blogs',
        // Batch 3: project and floor pages
        'lahore-sky-project', 'dfo-mall', 'food-court', 'it-park', 'studio-and-1-bedroom-apartments',
        'residential-appartments', 'hotel-appartments', 'our-project',
        // Batch 4: static/info pages. 'our-location' is also a post slug: the page wins, as on live.
        'why-choose-us', 'thank-you', 'lahore-sky-live', 'privacy-policy', 'our-location',
    ];

    /** template file => [view, overwrites global $wp_query (footer menu loses "current")] */
    private const TEMPLATES = [
        'about-us.php' => ['pages.about-us', false],
        'contact-us.php' => ['pages.contact-us', false],
        'blog-page.php' => ['pages.blog-page', true],
        'lahore-sky-project.php' => ['pages.lahore-sky-project', false],
        'dfo_mall.php' => ['pages.dfo-mall', false],
        'food_court.php' => ['pages.food-court', false],
        'it-park.php' => ['pages.it-park', false],
        'sky-terraces.php' => ['pages.sky-terraces', false],
        'residential_appartments.php' => ['pages.residential-appartments', false],
        'hotel_appartments.php' => ['pages.hotel-appartments', false],
        'elementor_header_footer' => ['pages.elementor', false],
        // Batch 4
        'default' => ['pages.default', false], // page.php (no custom template), e.g. why-choose-us
        'thanku-page.php' => ['pages.thank-you', false],
        'live-lahore-sky.php' => ['pages.live-lahore-sky', false],
        'privacy.php' => ['pages.privacy', false],
        'location.php' => ['pages.location', false], // Elementor "Full width" pages, rendered from _elementor_data
    ];

    /** ?ver= of Elementor's generated post-{id}.css on the live site (cache buster; file copied once from live). */
    private const ELEMENTOR_CSS_VERSIONS = [1928 => '1797301026'];

    public function __construct(private SiteContent $site, private Renderer $elementor, private Content $content) {}

    public function show(string $slug, int $page = 1): View
    {
        $model = $this->site->pageBySlug($slug);
        $template = $model ? $model->templateFile() : '';
        abort_unless($model && isset(self::TEMPLATES[$template]), 404);
        $post = $model->wp();
        [$view, $overridesQuery] = self::TEMPLATES[$template];
        request()->attributes->set('wpQueryOverridden', $overridesQuery);

        $base = wp_url('/'.$slug.'/');
        request()->attributes->set('menuCurrentUrl', $base);
        $title = Texturize::apply(e($post->post_title));
        $data = [
            'pageTitle' => $title.($page > 1 ? ' &#8211; Page '.$page : '').' &#8211; '.e($this->site->option('blogname', 'Lahore Sky')),
            'canonical' => $base,
            'shortlink' => wp_shortlink((int) $post->ID),
            'bodyClass' => BodyClass::forPage((int) $post->ID, $template, paged: $page),
            'sec' => new \App\Support\Site\PageSections($slug), // editable page sections (Step 7.3)
        ];

        if ($template === 'elementor_header_footer') {
            abort_unless(Renderer::usesElementor($this->site, (int) $post->ID), 404);
            $id = (int) $post->ID;
            $config = json_decode(file_get_contents(resource_path('elementor/frontend-config.json')), true);
            $config['urls'] = ['assets' => wp_url('/wp-content/plugins/elementor/assets/'),
                'ajaxurl' => wp_url('/wp-admin/admin-ajax.php'), 'uploadUrl' => url('/wp-content/uploads')];
            $config['post'] = ['id' => $id, 'title' => rawurlencode(html_entity_decode(strip_tags($data['pageTitle']), ENT_QUOTES | ENT_HTML5)),
                'excerpt' => '', 'featuredImage' => false];
            $data += [
                'bodyClass' => BodyClass::forPage($id, $template, elementorPage: true, elementorTemplate: 'full-width'),
                'elementorStyles' => true,
                'elementorHtml' => $this->elementor->render($id),
                'elementorWidgets' => $this->elementor->widgetTypes($id),
                'elementorPostId' => $id,
                'elementorCssVersion' => self::ELEMENTOR_CSS_VERSIONS[$id] ?? '',
                'elementorFrontendConfig' => $config,
            ];
            $data['bodyClass'] = BodyClass::forPage($id, $template, elementorPage: true, elementorTemplate: 'full-width');
        }

        $data['pageHeading'] = $title; // the_title()
        if ($template === 'default') {
            $data['contentHtml'] = $this->content->render((string) $post->post_content);
        }
        if ($template === 'live-lahore-sky.php') {
            $data['constructionSliders'] = $this->site->sliders('construction');
        }
        if ($template === 'about-us.php') {
            $data['testimonials'] = $this->site->testimonials();
        }
        if ($template === 'blog-page.php') {
            $perPage = 10; // the template hard-codes posts_per_page => 10
            $total = (int) ceil($this->site->publishedPostCount() / $perPage);
            abort_if($page > max(1, $total), 404);
            $data += [
                'posts' => $this->site->postCards($perPage, ($page - 1) * $perPage),
                'pagination' => Paginate::links($page, $total, $base),
                'sidebarPosts' => $this->site->postCards(3)->map(function ($p) {
                    $p->thumbnail = ''; // sidebar uses the 150x150 size only

                    return $p;
                }),
                'categoryListHtml' => $this->site->categoryListHtml(),
            ];
        }

        return view($view, $data);
    }
}
