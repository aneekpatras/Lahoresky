<?php

namespace App\Observers;

use App\Support\Site\SiteCache;

/**
 * Registered on every content model (AppServiceProvider): any save or delete makes the site cache read fresh data.
 * Term counts are refreshed by the admin pages after relations are synced (they change after "saved").
 */
class ContentObserver
{
    public function saved(): void
    {
        SiteCache::flush();
    }

    public function deleted(): void
    {
        SiteCache::flush();
    }
}
