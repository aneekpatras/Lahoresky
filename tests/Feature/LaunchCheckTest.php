<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Support\Env\EnvFile;
use App\Support\Env\LoadEnvironmentVariables;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

class LaunchCheckTest extends TestCase
{
    use DatabaseTransactions;

    private string $uploads;

    /** Recognisable fake values: none of them may ever appear in the output. */
    private const SECRETS = ['fake-recaptcha-site-0123', 'fake-recaptcha-secret-0123',
        'fake-mail-password-0123', 'fake-mail-user-0123', 'mail.fake-host.test', 'from@fake-sender.test',
        'notify@fake-sales.test', 'fake-admin-path-0123', 'launch.fake-site.test', 'hook.fake-crm.test'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploads = sys_get_temp_dir().DIRECTORY_SEPARATOR.'launch-check-'.Str::random(8);
        mkdir($this->uploads.DIRECTORY_SEPARATOR.'2024', 0777, true);
        file_put_contents($this->uploads.DIRECTORY_SEPARATOR.'2024'.DIRECTORY_SEPARATOR.'photo.webp', 'x');

        config([
            'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://launch.fake-site.test',
            'logging.default' => 'stack', 'logging.channels.stack.channels' => ['single'], 'logging.channels.single.level' => 'warning',
            'session.secure' => true, 'site.admin.path' => 'fake-admin-path-0123',
            'queue.default' => 'database',
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.fake-host.test', 'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.username' => 'fake-mail-user-0123', 'mail.mailers.smtp.password' => 'fake-mail-password-0123',
            'mail.from.address' => 'from@fake-sender.test',
            'site.leads.notify_to' => ['notify@fake-sales.test'],
            'site.leads.webhook_enabled' => true, 'site.leads.webhook_url' => 'https://hook.fake-crm.test/a',
            'site.leads.property_webhook_url' => 'https://hook.fake-crm.test/b',
            'site.recaptcha.site_key' => 'fake-recaptcha-site-0123', 'site.recaptcha.secret_key' => 'fake-recaptcha-secret-0123',
            'site.uploads.path' => $this->uploads, 'cache.default' => 'database',
        ]);
        $admin = User::factory()->create(['password' => Str::random(32)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();
    }

    protected function tearDown(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->uploads, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($this->uploads);
        parent::tearDown();
    }

    /** @return array{0: int, 1: string} exit code and output */
    private function run_(): array
    {
        $code = Artisan::call('launch:check');

        return [$code, Artisan::output()];
    }

    private function assertNoSecrets(string $out): void
    {
        $this->assertNotSame('', (string) config('app.key'));
        foreach ([...self::SECRETS, (string) config('app.key'), substr((string) config('app.key'), 7, 16)] as $secret) {
            $this->assertStringNotContainsString($secret, $out);
        }
    }

    public function test_all_checks_pass_on_a_ready_server_and_print_no_values(): void
    {
        [$code, $out] = $this->run_();

        $this->assertSame(0, $code, $out);
        $this->assertSame(19, substr_count($out, 'PASS  '), $out);
        $this->assertStringNotContainsString('FAIL', $out);
        $this->assertStringContainsString('All 19 checks passed.', $out);
        $this->assertNoSecrets($out);
    }

    public function test_each_problem_is_reported_as_fail_without_values(): void
    {
        file_put_contents($this->uploads.DIRECTORY_SEPARATOR.'2024'.DIRECTORY_SEPARATOR.'shell.php', '<?php');
        User::where('role', User::ROLE_ADMIN)->update(['role' => 'none']);
        config([
            'app.env' => 'local', 'app.debug' => true, 'app.url' => 'http://launch.fake-site.test',
            'logging.channels.single.level' => 'debug', 'session.secure' => false, 'site.admin.path' => 'login',
            'queue.default' => 'sync', 'mail.mailers.smtp.password' => '', 'site.leads.notify_to' => [], 'site.leads.webhook_enabled' => false,
            'site.recaptcha.secret_key' => '', 'database.default' => 'legacy',
        ]);

        $key = (string) config('app.key');
        config(['app.key' => '']);
        [$code, $out] = $this->run_();
        config(['app.key' => $key]);

        $this->assertSame(1, $code);
        foreach (['APP_ENV is production', 'APP_DEBUG is false', 'APP_URL uses https', 'LOG_LEVEL is warning or stricter',
            'SESSION_SECURE_COOKIE is on', 'ADMIN_PATH is set and valid', 'APP_KEY is set',
            'Legacy database is not required by the site', 'Queue connection runs jobs in the background',
            'Mail settings are filled', 'LEADS_NOTIFY_TO is set', 'Lead webhook (CRM) is enabled and both URLs are set', 'reCAPTCHA keys are set',
            'Uploads folder contains no PHP files', 'An admin user with two-factor by email exists'] as $label) {
            $this->assertMatchesRegularExpression('/^FAIL  '.preg_quote($label, '/').'/m', $out, $label);
        }
        foreach (['storage/ and bootstrap/cache/ are writable', 'public/.htaccess exists'] as $label) {
            $this->assertMatchesRegularExpression('/^PASS  '.preg_quote($label, '/').'/m', $out, $label);
        }
        $this->assertStringContainsString('missing: MAIL_PASSWORD', $out);
        $this->assertStringContainsString('missing: RECAPTCHA_SECRET_KEY', $out);
        $this->assertStringContainsString('1 PHP file(s) found', $out);
        $this->assertStringContainsString('driver: sync', $out);
        $this->assertStringContainsString('now: debug', $out);
        $this->assertNoSecrets($out);
    }

    /** The CRM webhook must be switched on with both URLs in production; only key names are printed. */
    public function test_lead_webhook_must_be_enabled_with_both_urls(): void
    {
        $label = 'Lead webhook (CRM) is enabled and both URLs are set';
        foreach ([
            [['site.leads.webhook_enabled' => false], 'missing: LEADS_WEBHOOK_ENABLED=true'],
            [['site.leads.webhook_url' => ''], 'missing: LEADS_WEBHOOK_URL'],
            [['site.leads.property_webhook_url' => '  '], 'missing: LEADS_PROPERTY_WEBHOOK_URL'],
            [['site.leads.webhook_enabled' => false, 'site.leads.webhook_url' => '', 'site.leads.property_webhook_url' => ''],
                'missing: LEADS_WEBHOOK_ENABLED=true, LEADS_WEBHOOK_URL, LEADS_PROPERTY_WEBHOOK_URL'],
        ] as [$config, $note]) {
            $saved = array_map(fn ($k) => config($k), array_combine(array_keys($config), array_keys($config)));
            config($config);
            [$code, $out] = $this->run_();
            config($saved);

            $this->assertSame(1, $code, $out);
            $this->assertMatchesRegularExpression('/^FAIL  '.preg_quote($label, '/').'  \('.preg_quote($note, '/').'\)\r?$/m', $out);
            $this->assertNoSecrets($out);
        }
        [$code, $out] = $this->run_();
        $this->assertSame(0, $code, $out);
        $this->assertMatchesRegularExpression('/^PASS  '.preg_quote($label, '/').'\r?$/m', $out);
    }

    /** An empty ADMIN_PATH fails even though the panel itself would work on the default path. "admin" is accepted. */
    public function test_empty_admin_path_fails_and_the_default_path_is_not_accepted(): void
    {
        foreach (['', '   ', '/'] as $empty) {
            config(['site.admin.path' => $empty]);
            $this->assertSame('lahoresky-admin', admin_path(), 'default still exists for local use');

            [$code, $out] = $this->run_();

            $this->assertSame(1, $code, $out);
            $this->assertMatchesRegularExpression('/^FAIL  ADMIN_PATH is set and valid  \(not set; the default path is not accepted in production\)\r?$/m', $out);
            $this->assertStringContainsString('1 of 19 checks failed.', $out);
            $this->assertNoSecrets($out);
        }

        foreach (['login', 'wp-admin', 'abc'] as $bad) {
            config(['site.admin.path' => $bad]);
            [, $out] = $this->run_();
            $this->assertMatchesRegularExpression('/^FAIL  ADMIN_PATH is set and valid  \(invalid or reserved/m', $out, $bad);
        }

        foreach (['admin', 'lahoresky-admin'] as $ok) {
            config(['site.admin.path' => $ok]);
            [$code, $out] = $this->run_();
            $this->assertSame(0, $code, $out);
            $this->assertMatchesRegularExpression('/^PASS  ADMIN_PATH is set and valid\r?$/m', $out, $ok);
        }
    }

    public function test_env_file_problems_name_only_the_line_and_key(): void
    {
        $file = $this->uploads.DIRECTORY_SEPARATOR.'env-test';
        file_put_contents($file, "APP_NAME=\"Fine\"\nGOOD_KEY=ok\n");
        $this->assertNull(EnvFile::problem($file));
        $this->assertNull(EnvFile::problem($file.'-missing'));

        file_put_contents($file, "APP_NAME=\"Fine\"\nBROKEN_KEY=\"\"null value-secret-0123\nGOOD_KEY=ok\n");
        $this->assertSame('line 2: BROKEN_KEY', EnvFile::problem($file));
    }

    /** The .env tolerance is for `php artisan launch:check` only; everything else stays strict. */
    public function test_env_tolerance_is_limited_to_artisan_launch_check(): void
    {
        $this->assertTrue(LoadEnvironmentVariables::tolerant('cli', ['artisan', 'launch:check']));
        $this->assertTrue(LoadEnvironmentVariables::tolerant('cli', ['/srv/app/artisan', 'launch:check', '-v']));

        foreach ([
            ['cli-server', ['artisan', 'launch:check']],   // `artisan serve` / php -S
            ['fpm-fcgi', ['artisan', 'launch:check']],
            ['apache2handler', []],
            ['cli', ['artisan', 'about']],
            ['cli', ['artisan', 'queue:work']],
            ['cli', ['artisan', 'migrate', 'launch:check']],
            ['cli', ['artisan', '--env=x', 'launch:check']],  // options first: strict (the safe side)
            ['cli', ['artisan', 'launch:check:other']],
            ['cli', ['other-script.php', 'launch:check']],
            ['cli', ['vendor/bin/phpunit', 'launch:check']],
            ['cli', []],
        ] as [$sapi, $argv]) {
            $this->assertFalse(LoadEnvironmentVariables::tolerant($sapi, $argv), $sapi.' '.implode(' ', $argv));
        }
    }

    /** A real web request (php -S, through public/index.php) with an unparseable env file still stops loudly. */
    public function test_a_web_request_with_an_unparseable_env_still_fails(): void
    {
        $env = base_path('.env.launchtest');
        file_put_contents($env, "APP_NAME=\"Fine\"\nBROKEN_KEY=\"\"null value-secret-0123\n");
        $sock = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
        fclose($sock);
        $server = new \Symfony\Component\Process\Process([PHP_BINARY, '-S', "127.0.0.1:$port", base_path('public/index.php')],
            public_path(), ['APP_ENV' => 'launchtest', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'], null, 60);
        try {
            $server->start();
            $body = false;
            for ($i = 0; $i < 50 && $body === false; $i++) {
                usleep(100_000);
                $body = @file_get_contents("http://127.0.0.1:$port/", false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]));
            }
            $this->assertNotFalse($body, 'server answered');
            $status = (int) explode(' ', $http_response_header[0] ?? 'HTTP/1.1 0')[1];
            usleep(200_000);
            $log = $server->getOutput().$server->getErrorOutput().$body;

            $this->assertStringContainsString('The environment file is invalid', $log, 'Laravel\'s own error, not tolerated');
            $this->assertStringNotContainsString('<html', strtolower($body), 'no page rendered');
            $this->assertNotSame(302, $status);
        } finally {
            $server->stop(1);
            @unlink($env);
        }
    }

    /** A real `php artisan` process with an unparseable env file: launch:check reports it, other commands still stop. */
    public function test_an_unparseable_env_is_one_fail_line_and_no_crash(): void
    {
        $env = base_path('.env.launchtest');
        file_put_contents($env, "APP_NAME=\"Fine\"\nBROKEN_KEY=\"\"null value-secret-0123\n");
        try {
            $run = fn (array $args) => tap(new \Symfony\Component\Process\Process([PHP_BINARY, 'artisan', ...$args], base_path(),
                ['APP_ENV' => 'launchtest', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '1'], null, 120))->run();

            $check = $run(['launch:check']);
            $out = $check->getOutput().$check->getErrorOutput();
            $this->assertSame(1, $check->getExitCode(), $out);
            $this->assertMatchesRegularExpression('/^FAIL\s+\.env file parses\s+\(line 2: BROKEN_KEY; its values were not loaded\)\r?$/m', $out);
            $this->assertStringContainsString('checks failed.', $out, 'every check still runs');
            $this->assertStringNotContainsString('value-secret-0123', $out);
            $this->assertStringNotContainsString('null value', $out);
            $this->assertStringNotContainsString('The environment file is invalid', $out);

            $other = $run(['about', '--only=environment']);
            $this->assertSame(1, $other->getExitCode());
            $this->assertStringContainsString('The environment file is invalid', $other->getOutput().$other->getErrorOutput());
        } finally {
            @unlink($env);
        }
    }
}
