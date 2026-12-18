<?php

namespace App\View\Composers;

use App\Models\Post;
use App\Support\Html\SafeHtml;
use App\Support\Site\SiteContent;
use App\Support\Wp\Texturize;
use Illuminate\View\View;

/**
 * Data for the themed "Page not found" page (errors/404, also shown for 410): title, body_class() of an error404
 * request and the Recent Posts widget (core/latest-posts: the 5 newest posts, get_the_title() unescaped).
 * Nothing in the menus is "current" on a 404, even when a controller had already set the queried page.
 */
class NotFoundComposer
{
    private const BODY = 'error404 wp-custom-logo wp-embed-responsive wp-theme-generatepress wp-child-theme-generatepress_child '
        .'right-sidebar nav-float-right separate-containers header-aligned-left dropdown-hover elementor-default elementor-kit-1927';

    public function __construct(private SiteContent $site) {}

    public function compose(View $view): void
    {
        request()->attributes->set('menuCurrentUrl', '');
        request()->attributes->set('wpQueryOverridden', false);
        view()->share('elementorStyles', false);
        view()->share('commentsOpen', false);
        request()->attributes->remove('layout.shared');

        $recent = Post::published()->latestFirst()->limit(5)->get()
            ->map(fn (Post $p) => '<li><a class="wp-block-latest-posts__post-title" href="'.e($this->site->permalink($p->wp())).'">'
                .SafeHtml::clean(Texturize::apply($p->title)).'</a></li>')
            ->implode("\n");

        $view->with([
            'pageTitle' => 'Page not found &#8211; '.e($this->site->option('blogname', 'Lahore Sky')),
            'bodyClass' => self::BODY,
            'recentPostsHtml' => $recent,
        ]);
    }
}
