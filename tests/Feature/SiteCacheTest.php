<?php

namespace Tests\Feature;

use App\Models\Option;
use App\Support\Site\SiteCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Step 7: the cross-request site cache, with a store that really serializes (the test default "array" does not). */
class SiteCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'file']);
        Cache::store('file')->forget('site:content-version');
    }

    public function test_pages_render_from_a_serializing_cache_store(): void
    {
        foreach (['/', '/blogs/', '/category/apartments/', '/how-to-buy-commercial-property-in-2024/'] as $url) {
            $first = $this->get($url)->assertOk()->getContent();
            $this->assertSame($first, $this->get($url)->assertOk()->getContent(), "$url: second (cached) render differs");
        }
    }

    public function test_saving_content_refreshes_the_cache(): void
    {
        DB::beginTransaction();
        try {
            $this->get('/')->assertOk()->assertSee('<title>Lahore Sky</title>', false); // fills the cache
            $version = SiteCache::version();
            $option = Option::where('key', 'blogname')->firstOrFail();
            $option->value = 'Cache Check Name';
            $option->save();
            $this->assertSame($version + 1, SiteCache::version());
            $this->app->forgetScopedInstances(); // a new request (the test app keeps per-request objects otherwise)
            $this->get('/')->assertOk()->assertSee('<title>Cache Check Name</title>', false);
        } finally {
            DB::rollBack();
            SiteCache::flush();
        }
    }
}
