<?php

use App\Support\Site\PageSectionSeeds;
use Illuminate\Database\Migrations\Migration;

/** First fill of the batch 2 pages from database/data/page-sections/*.json (taken from the views; missing rows only). */
return new class extends Migration
{
    public function up(): void
    {
        PageSectionSeeds::insertMissing(['dfo-mall', 'food-court', 'studio-and-1-bedroom-apartments', 'residential-appartments']);
    }

    public function down(): void
    {
        \DB::table('page_sections')->whereIn('page_slug', ['dfo-mall', 'food-court', 'studio-and-1-bedroom-apartments', 'residential-appartments'])->delete();
    }
};
