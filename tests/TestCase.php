<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //

    /**
     * Laravel's test client trims the trailing slash off every URL; WordPress URLs need it (and a URL without it
     * must answer 301), so requests are sent exactly as written.
     */
    protected function prepareUrlForRequest($uri)
    {
        $uri = (string) ($uri instanceof \Illuminate\Support\Uri ? $uri->value() : $uri);

        return str_starts_with($uri, 'http') ? $uri : rtrim(config('app.url'), '/').'/'.ltrim($uri, '/');
    }
}
