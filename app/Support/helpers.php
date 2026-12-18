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

if (! function_exists('admin_path')) {
    /**
     * URL path of the admin panel (no slashes). ADMIN_PATH when it is valid: 5-40 lowercase letters, digits and "-",
     * and not a reserved or site path ("admin" is allowed). Otherwise the default, "lahoresky-admin". Production must set
     * ADMIN_PATH explicitly (`php artisan launch:check` fails without it).
     */
    function admin_path(): string
    {
        $path = strtolower(trim((string) config('site.admin.path'), '/'));
        $reserved = array_merge(['wp-admin', 'wp-login', 'login', 'dashboard', 'filament',
            'livewire', 'property', 'property-item', 'category', 'tag', 'blogs', 'leads', 'up'], \App\Http\Controllers\PageController::SLUGS);
        if (preg_match('/^[a-z0-9-]{5,40}$/', $path) && ! in_array($path, $reserved, true)) {
            return $path;
        }

        return (string) config('site.admin.default_path', 'lahoresky-admin');
    }
}

if (! function_exists('is_backend_path')) {
    /** Admin panel, Livewire and Filament endpoints: not public site URLs (no slash/legacy redirects). */
    function is_backend_path(string $path): bool
    {
        $first = explode('/', ltrim($path, '/'))[0];

        return $first === admin_path() || $first === 'filament' || str_starts_with($first, 'livewire');
    }
}
