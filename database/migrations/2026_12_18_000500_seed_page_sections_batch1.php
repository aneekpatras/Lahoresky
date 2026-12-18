<?php

use App\Support\Site\PageSectionSeeds;
use Illuminate\Database\Migrations\Migration;

/** First fill of the batch 1 pages from database/data/page-sections/*.json (taken from the views; missing rows only). */
return new class extends Migration
{
    public function up(): void
    {
        PageSectionSeeds::insertMissing(['lahore-sky-project', 'it-park', 'hotel-appartments']);
    }

    public function down(): void
    {
        \DB::table('page_sections')->whereIn('page_slug', ['lahore-sky-project', 'it-park', 'hotel-appartments'])->delete();
    }
};
