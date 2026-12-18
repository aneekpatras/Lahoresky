<?php

namespace Tests\Feature;

/** Step 7.3 batch 1 pages, run through the shared page section checks (labels included). */
class PageSectionsBatch1SharedTest extends PageSectionsTestCase
{
    protected const PAGES = [
        'lahore-sky-project' => ['/lahore-sky-project/', 'lahore-sky-project'],
        'it-park' => ['/it-park/', 'it-park'],
        'hotel-appartments' => ['/hotel-appartments/', 'hotel-appartments'],
    ];
}
