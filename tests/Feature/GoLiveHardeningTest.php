<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\Comment;
use App\Models\Post;
use App\Support\Site\CommentGuard;
use App\Support\Site\SiteContent;
use App\Support\TrustedProxies;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Pre-launch audit fixes (PROGRESS.md 7.5). */
class GoLiveHardeningTest extends TestCase
{
    use DatabaseTransactions;

    /** Apache: the app adds the trailing slash, so .htaccess must never strip it (that loops). */
    public function test_htaccess_does_not_strip_trailing_slashes(): void
    {
        $htaccess = file_get_contents(public_path('.htaccess'));
        $rules = preg_replace('/^\s*#.*$/m', '', $htaccess);

        $this->assertDoesNotMatchRegularExpression('~RewriteCond\s+%\{REQUEST_URI\}\s+\(\.\+\)/\$~', $rules);
        $this->assertDoesNotMatchRegularExpression('~RewriteRule\s+\S+\s+%1\s+\[[^\]]*R=30[12]~', $rules);
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $rules);

        // the app side: a page without the slash gets one 301 to the slash form, which then answers 200
        $this->get('/about-us')->assertStatus(301)->assertRedirect(wp_url('/about-us/'));
        $this->get('/about-us/')->assertOk();
    }

    public function test_security_headers_on_public_pages_redirects_and_admin(): void
    {
        $responses = [
            'page' => $this->get('/about-us/')->assertOk(),
            'redirect' => $this->get('/about-us')->assertStatus(301),
            'not found' => $this->get('/no-such-page-here/')->assertNotFound(),
            'admin login' => $this->get('/'.admin_path().'/login')->assertOk(),
        ];
        foreach ($responses as $what => $response) {
            foreach (SecurityHeaders::HEADERS as $name => $value) {
                $this->assertSame($value, $response->headers->get($name), "$what: $name");
            }
            $this->assertFalse($response->headers->has('Strict-Transport-Security'), "$what: no HSTS over HTTP");
            $this->assertFalse($response->headers->has('Content-Security-Policy'), "$what: no CSP yet");
        }

        $https = $this->get(preg_replace('~^http:~', 'https:', wp_url('/about-us/')))->assertOk();
        $this->assertSame(SecurityHeaders::HSTS, $https->headers->get('Strict-Transport-Security'));
    }

    public function test_session_cookie_is_secure_in_production_and_http_only_lax(): void
    {
        $this->assertTrue($this->sessionConfig('production', null)['secure']);
        $this->assertFalse($this->sessionConfig('local', null)['secure']);
        $this->assertFalse($this->sessionConfig('production', 'false')['secure']);
        $this->assertTrue($this->sessionConfig('local', 'true')['secure']);

        $cookie = collect($this->get('/'.admin_path().'/login')->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_trusted_proxies_come_from_env_and_default_to_none(): void
    {
        $ip = function (): string {
            $request = \Illuminate\Http\Request::create('/', 'GET', server: ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7']);

            return app(TrustProxies::class)->handle($request, fn ($r) => response($r->ip()))->getContent();
        };
        try {
            TrustedProxies::apply('');
            $this->assertSame('10.0.0.5', $ip());

            TrustedProxies::apply(' 10.0.0.0/24 , 192.0.2.1 ');
            $this->assertSame('203.0.113.7', $ip());

            TrustedProxies::apply('192.0.2.1');
            $this->assertSame('10.0.0.5', $ip());

            TrustedProxies::apply('*');
            $this->assertSame('203.0.113.7', $ip());
        } finally {
            TrustProxies::flushState();
        }
    }

    public function test_uploads_never_run_scripts_or_list_folders(): void
    {
        $files = [public_path('wp-content/uploads/.htaccess'), public_path('wp-content/uploads/elementor/2/.htaccess'),
            public_path('wp-content/uploads/elementor/design-system-sync/panorama_A1C7E000_AB74_1355_41B6_64BC2A929580_0/.htaccess')];
        foreach ($files as $file) {
            $rules = file_get_contents($file);
            $this->assertMatchesRegularExpression('/^Options -Indexes -ExecCGI$/m', $rules, $file);
            $this->assertMatchesRegularExpression('/<FilesMatch "[^"]*php[^"]*">\s*Require all denied\s*<\/FilesMatch>/', $rules, $file);
            $this->assertDoesNotMatchRegularExpression('/^\s*(Order|Allow from|Deny from|<IfModule)/mi', $rules, $file);
            $this->assertStringNotContainsString('index.php', $rules, $file);
        }
        $this->assertMatchesRegularExpression('/^Options -Indexes$/m', file_get_contents(public_path('.htaccess')));

        $nginx = file_get_contents(base_path('docs/server/nginx-uploads.conf'));
        $this->assertStringContainsString('autoindex off;', $nginx);
        $this->assertStringContainsString('location ^~ /wp-content/uploads/ {', $nginx);
        $this->assertStringContainsString("    location ~* \\.(php\\d*|phtml|phar|", $nginx);
        $this->assertMatchesRegularExpression('/suspected\)\$ \{\s*return 403;/', $nginx);
    }

    public function test_production_env_template_has_safe_defaults_and_no_values_for_secrets(): void
    {
        $parse = fn (string $file) => collect(file(base_path($file), FILE_IGNORE_NEW_LINES))
            ->filter(fn ($l) => preg_match('/^[A-Z][A-Z0-9_]*=/', $l))
            ->mapWithKeys(fn ($l) => [strstr($l, '=', true) => substr(strstr($l, '='), 1)]);
        $prod = $parse('.env.production.example');

        foreach (['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'warning', 'SESSION_SECURE_COOKIE' => 'true',
            'SESSION_ENCRYPT' => 'true', 'APP_KEY' => '', 'ADMIN_PATH' => 'lahoresky-admin', 'TRUSTED_PROXIES' => ''] as $key => $value) {
            $this->assertSame($value, $prod->get($key), $key);
        }
        $this->assertSame([], array_values(array_diff($parse('.env.example')->keys()->all(), $prod->keys()->all())),
            'every key of .env.example is in the production template');
        // Gmail SMTP (owner's choice): host, port, scheme and the sending address are in the template; never the password.
        $sender = $prod->get('MAIL_FROM_ADDRESS');
        $this->assertNotFalse(filter_var($sender, FILTER_VALIDATE_EMAIL));
        foreach (['MAIL_MAILER' => 'smtp', 'MAIL_HOST' => 'smtp.gmail.com', 'MAIL_PORT' => '587', 'MAIL_SCHEME' => 'null',
            'MAIL_USERNAME' => $sender, 'MAIL_PASSWORD' => ''] as $key => $value) {
            $this->assertSame($value, $prod->get($key), $key);
        }
        $this->assertSame('true', $prod->get('LEADS_WEBHOOK_ENABLED'), 'the CRM webhook is on in production');
        $this->assertSame('false', $parse('.env.example')->get('LEADS_WEBHOOK_ENABLED'), 'and off by default elsewhere');
        foreach ($prod->except(['MAIL_HOST', 'MAIL_USERNAME', 'LEADS_WEBHOOK_ENABLED']) as $key => $value) {
            if (preg_match('/PASSWORD|SECRET|_KEY$|TOKEN|_ID$|WEBHOOK|EMAIL|PHONE|WHATSAPP|NOTIFY|USERNAME|CONVERSION|^APP_URL$|^MAIL_HOST$/', $key)) {
                $this->assertSame('', $value, "$key must be empty in the template");
            }
        }
        $this->assertStringContainsString('.env.production.example', file_get_contents(base_path('docs/DEPLOY.md')));
    }

    public function test_comment_form_has_an_off_screen_honeypot_and_a_minimum_time(): void
    {
        $post = Post::published()->where('comment_status', 'open')->firstOrFail();
        $url = app(SiteContent::class)->permalink($post->wp());
        $fields = ['comment_post_ID' => $post->wp_id, 'comment_parent' => 0, 'author' => 'Reader',
            'email' => 'reader@example.test', 'url' => '', 'comment' => 'Guard test '.uniqid(), CommentGuard::HONEYPOT => ''];
        $count = fn () => Comment::where('commentable_id', $post->id)->where('author_name', 'Reader')->count();
        $send = function (array $extra = []) use ($fields) {
            RateLimiter::clear('comment-flood:127.0.0.1');

            return $this->withHeader('Origin', rtrim(config('app.url'), '/'))->post('/wp-comments-post.php', $extra + $fields);
        };

        // the form carries the honeypot once, inside the form, and showing it records the time in the session
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, CommentGuard::HONEYPOT_HTML));
        $this->assertMatchesRegularExpression('~<form [^>]*id="commentform".*'.preg_quote(CommentGuard::HONEYPOT_HTML, '~').'\s*</p></form>~s', $html);
        $this->assertIsInt(session(CommentGuard::sessionKey($post->wp_id)));
        $before = $count();

        $send()->assertStatus(429);                         // right after the page was shown: too fast
        $this->assertSame($before, $count());

        $this->travel(CommentGuard::MIN_SECONDS + 1)->seconds();
        $send([CommentGuard::HONEYPOT => 'http://spam.example.test'])->assertRedirect($url.'#respond');
        $this->assertSame($before, $count(), 'a filled honeypot looks accepted but stores nothing');

        $send()->assertRedirect($url.'#respond');           // a person, after a few seconds
        $this->assertSame($before + 1, $count());
        $this->assertSame('pending', Comment::latest('id')->first()->status);

        session()->forget(CommentGuard::sessionKey($post->wp_id));
        $send(['comment' => 'No page shown '.uniqid()])->assertStatus(419);   // a post without the page in this session
        $this->assertSame($before + 1, $count());
    }

    /** config/session.php evaluated with the given APP_ENV and SESSION_SECURE_COOKIE (null: not set). */
    private function sessionConfig(string $appEnv, ?string $secure): array
    {
        $names = ['APP_ENV', 'SESSION_SECURE_COOKIE'];
        $saved = [];
        foreach ($names as $name) {
            $saved[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)];
        }
        try {
            foreach (['APP_ENV' => $appEnv, 'SESSION_SECURE_COOKIE' => $secure] as $name => $value) {
                if ($value === null) {
                    unset($_SERVER[$name], $_ENV[$name]);
                    putenv($name);
                } else {
                    $_SERVER[$name] = $_ENV[$name] = $value;
                    putenv("$name=$value");
                }
            }

            return require config_path('session.php');
        } finally {
            foreach ($saved as $name => [$server, $env, $put]) {
                $server === null ? $_SERVER = array_diff_key($_SERVER, [$name => 1]) : $_SERVER[$name] = $server;
                $env === null ? $_ENV = array_diff_key($_ENV, [$name => 1]) : $_ENV[$name] = $env;
                $put === false ? putenv($name) : putenv("$name=$put");
            }
        }
    }
}
