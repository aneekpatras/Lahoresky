<?php

use App\Support\Site\PageSectionSeeds;
use Illuminate\Database\Migrations\Migration;

/** First fill of the batch 3 pages from database/data/page-sections/*.json (taken from the views; missing rows only). */
return new class extends Migration
{
    public function up(): void
    {
        PageSectionSeeds::insertMissing(['home-page', 'about-us', 'privacy-policy', 'lahore-sky-live']);
    }

    public function down(): void
    {
        \DB::table('page_sections')->whereIn('page_slug', ['home-page', 'about-us', 'privacy-policy', 'lahore-sky-live'])->delete();
    }
};
