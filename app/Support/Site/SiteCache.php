<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\Cache;

/**
 * Cross-request cache for small data every page reads (options, categories). Only arrays and scalars are cached. Keys carry a content version;
 * any content save bumps the version (App\Observers\ContentObserver), so stale entries are never read again and
 * expire on their own.
 */
class SiteCache
{
    private const VERSION_KEY = 'site:content-version';

    private const TTL = 86400;

    public static function remember(string $key, \Closure $callback): mixed
    {
        return Cache::remember('site:v'.self::version().':'.$key, self::TTL, $callback);
    }

    /**
     * All categories by id, ordered by name. Cached as plain rows: Laravel's cache does not unserialize objects
     * (cache.serializable_classes), so models are rebuilt from the rows.
     */
    public static function categories(): \Illuminate\Support\Collection
    {
        $rows = self::remember('categories', fn () => \App\Models\Category::orderBy('name')->get()
            ->map(fn ($c) => $c->getAttributes())->all());

        return \App\Models\Category::hydrate($rows)->keyBy('id');
    }

    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    /** Call after any content change. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
