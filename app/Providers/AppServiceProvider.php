<?php

namespace App\Providers;

use App\View\Composers\LayoutComposer;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Support\Site\SiteContent::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The router keeps a controller instance on its route, with the services injected into it (SiteContent,
        // SiteQueries and their per-request memos). Drop it after each request, so a process that serves several
        // requests (tests, long-running workers) never answers with another request's data.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Foundation\Http\Events\RequestHandled::class,
            fn ($event) => $event->request->route()?->flushController());

        // A password reset from the "Forgot password?" link ends that user's other sessions, like `admin:password`.
        // (Filament already changes the remember token; AuthenticateSession also logs out sessions with the old hash.)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\PasswordReset::class, function ($event): void {
            if (config('session.driver') === 'database') {
                \Illuminate\Support\Facades\DB::table((string) config('session.table', 'sessions'))
                    ->where('user_id', $event->user->getAuthIdentifier())->delete();
            }
        });

        \App\Support\TrustedProxies::apply(config('site.trusted_proxies'));
        View::composer(['layouts.app', 'partials.*', 'pages.*'], LayoutComposer::class);
        // the exception handler renders "errors::404"; errors/410 includes "errors.404"
        View::composer(['errors::404', 'errors.404'],\App\View\Composers\NotFoundComposer::class);
        // Production: canonical, shortlink, sitemap, robots and redirect URLs use APP_URL, never the request's Host
        // header (a forged Host would otherwise end up in cached pages). Local tools keep the address they call.
        if ($this->app->isProduction() && config('app.url')) {
            \Illuminate\Support\Facades\URL::forceRootUrl(rtrim(config('app.url'), '/'));
            if (str_starts_with(config('app.url'), 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }
        // short, stable type names in the categorizables / taggables / seo tables
        // Lead forms: a few per minute and per day from one IP. Answers in the JSON shape the form scripts read.
        \Illuminate\Support\Facades\RateLimiter::for('leads', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($r->ip()),
            \Illuminate\Cache\RateLimiting\Limit::perDay(30)->by($r->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('comments', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perHour(20)->by($r->ip()));
        // any content change makes cached site data (options, categories) fresh again
        foreach ([\App\Models\Post::class, \App\Models\Property::class, \App\Models\Page::class, \App\Models\Category::class,
            \App\Models\Tag::class, \App\Models\Media::class, \App\Models\Menu::class, \App\Models\MenuItem::class,
            \App\Models\Option::class, \App\Models\Slider::class, \App\Models\Testimonial::class, \App\Models\Seo::class,
            \App\Models\Comment::class, \App\Models\PageSection::class] as $model) {
            $model::observe(\App\Observers\ContentObserver::class);
        }
        Relation::enforceMorphMap(['post' => \App\Models\Post::class, 'property' => \App\Models\Property::class,
            'page' => \App\Models\Page::class]);
        //
    }
}
