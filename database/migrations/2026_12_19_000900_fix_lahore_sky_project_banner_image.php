<?php

use App\Support\Site\SiteCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Live bug: the desktop banner <img> on lahore-sky-project pointed at the brochure PDF (a broken image). It now shows
 * the same banner as the mobile version. Only changed if the value is still the original one (an admin edit wins).
 */
return new class extends Migration
{
    private const PDF = '{site}/wp-content/uploads/2026/04/Lahore-Sky-Brochure-26-1.pdf';

    private const IMAGE = '{site}/wp-content/uploads/2024/05/2048x-1675.webp';

    public function up(): void
    {
        if (DB::table('page_sections')->where('page_slug', 'lahore-sky-project')->where('key', 'b01.img4')->where('value', self::PDF)
            ->update(['value' => self::IMAGE, 'updated_at' => now()])) {
            SiteCache::flush();
        }
    }

    public function down(): void
    {
        if (DB::table('page_sections')->where('page_slug', 'lahore-sky-project')->where('key', 'b01.img4')->where('value', self::IMAGE)
            ->update(['value' => self::PDF, 'updated_at' => now()])) {
            SiteCache::flush();
        }
    }
};
