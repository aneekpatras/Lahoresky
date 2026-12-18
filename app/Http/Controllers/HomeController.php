<?php

namespace App\Http\Controllers;

use App\Support\Site\SiteContent;
use App\Support\Wp\BodyClass;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(SiteContent $site): View
    {
        // "/?s=…" was WordPress search (not built): owner decision, 404 instead of showing the home page
        abort_if(request()->query->has('s'), 404);
        $frontId = $site->frontPageId();
        request()->attributes->set('wpQueryOverridden', true); // frontpage.php reassigns $wp_query

        return view('pages.front-page', [
            'pageTitle' => e($site->option('blogname', 'Lahore Sky')),
            'canonical' => url('/').'/',
            'shortlink' => url('/').'/', // wp_get_shortlink() of the front page is the home URL
            'bodyClass' => BodyClass::forPage($frontId, 'frontpage.php', isFront: true, elementorPage: true),
            'elementorStyles' => true, // Elementor CSS + fonts instead of the block library
            'homeSliders' => $site->sliders('home'),
            'testimonials' => $site->testimonials(),
            'latestPosts' => $site->latestPosts(3),
            'sec' => new \App\Support\Site\PageSections('home-page'), // editable page sections (Step 7.3)
        ]);
    }
}
