<?php

use App\Http\Controllers\ContentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Step 6: sitemap and robots (robots.txt is a route, not a file in public/, so its sitemap URL uses the site's own address)
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots'])->name('robots');

// Batch 2 pages (custom theme templates). Permalinks keep the WordPress trailing slash.
Route::get('/blogs/page/{page}/', fn (PageController $c, int $page) => $page === 1 ? redirect(wp_url('/blogs/'), 301) : $c->show('blogs', $page))
    ->whereNumber('page');
$pageSlugs = PageController::SLUGS;

// Batch 5: dynamic content (property list/single, category archives, blog single posts)
Route::get('/property/', [ContentController::class, 'properties']);
Route::get('/property/page/{page}/', fn (ContentController $c, int $page) => $page === 1 ? redirect(wp_url('/property/'), 301) : $c->properties($page))->whereNumber('page');
Route::get('/property-item/{slug}/', [ContentController::class, 'property']);
Route::get('/category/{path}/page/{page}/', [ContentController::class, 'category'])->where('path', '[a-z0-9-]+(?:/[a-z0-9-]+)*')->whereNumber('page');
Route::get('/category/{path}/', [ContentController::class, 'category'])->where('path', '[a-z0-9-]+(?:/[a-z0-9-]+)*');
// Step 6: tag archives were removed (owner decision): 410 Gone for the old tag URLs (incl. paged and feeds), 404 for
// tags that never existed. The themed errors/410 page is the same as the 404 page.
Route::get('/tag/{slug}/{rest?}', fn (string $slug) => abort(\App\Models\Tag::where('slug', $slug)->exists() ? 410 : 404))
    ->where('slug', '[a-z0-9-]+')->where('rest', '(?:page/[0-9]+|feed)/?');
// Pages and blog posts share /{slug}/. Laravel keeps one route per URI, so a single route dispatches:
// converted page slugs go to PageController (a page wins on a shared slug, e.g. our-location), the rest are posts.
Route::get('/{slug}/', fn (string $slug) => in_array($slug, $pageSlugs, true)
    ? app(PageController::class)->show($slug)
    : app(ContentController::class)->post($slug))->where('slug', '(?!property$)[a-z0-9-]+');

// Step 5: lead forms (all four forms post here; replaces admin-ajax.php) and comments (form action unchanged).
Route::post('/leads/submit', [\App\Http\Controllers\LeadController::class, 'store'])
    ->middleware('throttle:leads')->name('leads.submit');
Route::post('/wp-comments-post.php', [\App\Http\Controllers\CommentController::class, 'store'])
    ->middleware('throttle:comments')->name('comments.store');

// Every other GET URL: 404 through the web middleware (so the themed page also sets the XSRF cookie the forms need).
Route::fallback(fn () => abort(404));
