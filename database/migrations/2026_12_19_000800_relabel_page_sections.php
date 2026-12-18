<?php

use App\Support\Site\PageSectionSeeds;
use Illuminate\Database\Migrations\Migration;

/** Clear admin names for the page sections (tools/sections/relabel.py). Only label and group_label change. */
return new class extends Migration
{
    public const SLUGS = ['lahore-sky-project', 'it-park', 'hotel-appartments', 'dfo-mall', 'food-court',
        'studio-and-1-bedroom-apartments', 'residential-appartments', 'home-page', 'about-us', 'privacy-policy', 'lahore-sky-live'];

    public function up(): void
    {
        PageSectionSeeds::syncLabels(self::SLUGS);
    }

    public function down(): void
    {
        // the old generated labels are in git history; nothing else to undo
    }
};
