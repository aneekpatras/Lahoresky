<?php

namespace App\View\Composers;

use App\Support\Site\SiteContent;
use App\Support\Wp\MenuRenderer;
use Illuminate\View\View;

/** Shared data for the layout, header and footer (menus, logo, theme asset base URL). */
class LayoutComposer
{
    public function __construct(private SiteContent $site, private MenuRenderer $menus) {}

    public function compose(View $view): void
    {
        // computed once per request (layout, header and footer partials all compose); kept on the request, not in a
        // static, so one process serving several requests (tests, workers) never reuses another request's menus
        $cache = request()->attributes->get('layout.shared');
        if ($cache === null) {
            // The queried page stays the menu's "current" item on paged URLs (/blogs/page/2/ -> /blogs/).
            $current = request()->attributes->get('menuCurrentUrl') ?? rtrim(url()->current(), '/').'/';
            $isFront = request()->is('/');
            $cache = [
                'site' => $this->site,
                'themeUri' => url('/wp-content/themes/generatepress_child'),
                'customLogo' => $this->site->customLogo($isFront),
                'menus' => [
                    'left-side' => $this->menus->render('left-side', ['menu_class' => 'custom-menu-class  '], $current),
                    'right-side' => $this->menus->render('right-side', ['menu_class' => 'custom-menu-class  '], $current),
                    'mobile-menu' => $this->menus->render('mobile-menu', ['menu_class' => 'custom-menu-class', 'container_id' => 'menu-list'], $current),
                    // Templates that overwrite the global $wp_query (frontpage.php, blog-page.php, property.php)
                    // make WordPress lose the "current" context before the footer menu renders.
                    'quicklinks' => $this->menus->render('quicklinks', ['menu_class' => 'quicklinks'],
                        request()->attributes->get('wpQueryOverridden', false) ? '' : $current),
                ],
            ];
            request()->attributes->set('layout.shared', $cache);
        }
        $view->with($cache);
    }
}
