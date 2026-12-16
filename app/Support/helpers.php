<?php

if (! function_exists('wp_url')) {
    /** Like url(), but keeps a trailing slash exactly as given (WordPress permalinks end with "/"). */
    function wp_url(string $path = '/'): string
    {
        $base = rtrim(url('/'), '/');
        $path = '/'.ltrim($path, '/');

        return $base.$path;
    }
}

if (! function_exists('wp_shortlink')) {
    /** wp_get_shortlink(): "/?p=ID" for any published page, post or property; the front page's is the home URL. */
    function wp_shortlink(int $wpId): string
    {
        return $wpId === app(\App\Support\Site\SiteContent::class)->frontPageId() ? wp_url('/') : wp_url('/?p='.$wpId);
    }
}
