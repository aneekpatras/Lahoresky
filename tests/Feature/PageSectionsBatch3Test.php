<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;

/** Step 7.3 batch 3: home (front page), about-us, privacy-policy, lahore-sky-live. */
class PageSectionsBatch3Test extends PageSectionsTestCase
{
    protected const PAGES = [
        'home-page' => ['/', 'front-page'],
        'about-us' => ['/about-us/', 'about-us'],
        'privacy-policy' => ['/privacy-policy/', 'privacy'],
        'lahore-sky-live' => ['/lahore-sky-live/', 'live-lahore-sky'],
    ];

    public function test_database_driven_parts_and_contact_data_stay_outside_the_sections(): void
    {
        // the privacy email comes from config, the live video from site settings, sliders/testimonials/posts from their tables
        $this->assertFalse(PageSection::where('value', 'like', '%@%')->exists());
        foreach (['privacy' => "config('site.contact.privacy_email')", 'live-lahore-sky' => "option('live_video'", 'front-page' => '$homeSliders',
            'about-us' => '$t->client_name'] as $view => $code) {
            $this->assertStringContainsString($code, file_get_contents(resource_path('views/pages/'.$view.'.blade.php')), $view);
        }
        $this->assertStringContainsString('<i class="fa fa-recycle"', file_get_contents(resource_path('views/pages/live-lahore-sky.blade.php')));
        $this->assertFalse(PageSection::where('page_slug', 'lahore-sky-live')->where('value', 'like', '%<i %')->exists());
    }

    public function test_the_front_page_edit_links_to_the_home_address(): void
    {
        $this->edit('home-page')->assertActionHasUrl('view', url('/').'/');
        $this->assertSame('home-page', Page::where('wp_id', app(\App\Support\Site\SiteContent::class)->frontPageId())->value('slug'));
    }
}
