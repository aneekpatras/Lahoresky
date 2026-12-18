<?php

namespace Tests\Feature;

/** Step 7.3 batch 2: dfo-mall, food-court, studio-and-1-bedroom-apartments, residential-appartments. */
class PageSectionsBatch2Test extends PageSectionsTestCase
{
    protected const PAGES = [
        'dfo-mall' => ['/dfo-mall/', 'dfo-mall'],
        'food-court' => ['/food-court/', 'food-court'],
        'studio-and-1-bedroom-apartments' => ['/studio-and-1-bedroom-apartments/', 'sky-terraces'],
        'residential-appartments' => ['/residential-appartments/', 'residential-appartments'],
    ];
}
