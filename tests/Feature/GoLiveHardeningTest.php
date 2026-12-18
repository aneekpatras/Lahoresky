<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Support\TrustedProxies;
use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

/** Pre-launch audit fixes (PROGRESS.md 7.5). */
class GoLiveHardeningTest extends TestCase
{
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
