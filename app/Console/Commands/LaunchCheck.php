<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Env\EnvFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pre-launch checks (docs/DEPLOY.md section 10). Prints PASS/FAIL per check and never a value from .env: only
 * whether it is set or valid (plus harmless names such as the queue driver or the log level).
 * Exit code 0 when everything passes, 1 otherwise.
 */
class LaunchCheck extends Command
{
    protected $signature = 'launch:check';

    protected $description = 'Check production settings before launch (prints PASS/FAIL, no secrets)';

    /** Log levels that are quiet enough for production. */
    public const QUIET_LEVELS = ['warning', 'error', 'critical', 'alert', 'emergency'];

    public function handle(): int
    {
        $failed = 0;
        foreach ($this->checks() as $label => $check) {
            try {
                [$ok, $note] = $check();
            } catch (\Throwable $e) {
                [$ok, $note] = [false, 'check failed ('.class_basename($e).')'];
            }
            $failed += $ok ? 0 : 1;
            $this->line(($ok ? '<info>PASS</info>' : '<error>FAIL</error>').'  '.$label.($note !== '' ? '  ('.$note.')' : ''));
        }
        $total = count($this->checks());
        $this->newLine();
        $this->line($failed === 0 ? "<info>All $total checks passed.</info>" : "<error>$failed of $total checks failed.</error>");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array<string, \Closure(): array{0: bool, 1: string}> */
    private function checks(): array
    {
        $filled = fn (mixed $v) => trim((string) $v) !== '';

        return [
            '.env file parses' => function () {
                $problem = EnvFile::problem(app()->environmentFilePath());

                return [$problem === null, $problem === null ? '' : $problem.'; its values were not loaded'];
            },
            'APP_ENV is production' => fn () => [config('app.env') === 'production', ''],
            'APP_DEBUG is false' => fn () => [config('app.debug') === false, ''],
            'APP_URL uses https' => fn () => [str_starts_with((string) config('app.url'), 'https://'), ''],
            'LOG_LEVEL is warning or stricter' => function () {
                $levels = $this->logLevels();
                $loud = array_diff($levels, self::QUIET_LEVELS);

                return [$levels !== [] && $loud === [], $loud ? 'now: '.implode(', ', array_unique($loud)) : ''];
            },
            'SESSION_SECURE_COOKIE is on' => fn () => [config('session.secure') === true, ''],
            // The default path of admin_path() is for local use only: production needs an explicit value.
            'ADMIN_PATH is set and valid' => function () use ($filled) {
                $set = strtolower(trim((string) config('site.admin.path'), '/'));
                if (! $filled($set)) {
                    return [false, 'not set; the default path is not accepted in production'];
                }

                return [admin_path() === $set, admin_path() === $set ? '' : 'invalid or reserved: 5-40 of a-z, 0-9, -'];
            },
            'APP_KEY is set' => fn () => [$filled(config('app.key')), ''],
            'Database connection works' => function () {
                DB::connection()->select('select 1');

                return [true, ''];
            },
            'Legacy database is not required by the site' => function () {
                $default = config('database.default');
                $same = config("database.connections.$default.database") === config('database.connections.legacy.database')
                    && config("database.connections.$default.host") === config('database.connections.legacy.host');

                return [$default !== 'legacy' && ! $same, 'only legacy:import uses it; remove LEGACY_DB_* after cut-over'];
            },
            'Queue connection runs jobs in the background' => function () {
                $queue = (string) config('queue.default');

                return [! in_array($queue, ['null', 'sync', ''], true), 'driver: '.($queue ?: 'none')];
            },
            'Mail settings are filled' => function () use ($filled) {
                $mailer = (string) config('mail.default');
                $missing = [];
                if (in_array($mailer, ['log', 'array', ''], true)) {
                    $missing[] = 'MAIL_MAILER';
                }
                if ($mailer === 'smtp') {
                    foreach (['host' => 'MAIL_HOST', 'port' => 'MAIL_PORT', 'username' => 'MAIL_USERNAME', 'password' => 'MAIL_PASSWORD'] as $key => $env) {
                        if (! $filled(config("mail.mailers.smtp.$key"))) {
                            $missing[] = $env;
                        }
                    }
                }
                if (! $filled(config('mail.from.address'))) {
                    $missing[] = 'MAIL_FROM_ADDRESS';
                }

                return [$missing === [], $missing ? 'missing: '.implode(', ', $missing) : ''];
            },
            'LEADS_NOTIFY_TO is set' => fn () => [config('site.leads.notify_to') !== [], ''],
            'Lead webhook (CRM) is enabled and both URLs are set' => function () use ($filled) {
                $missing = array_keys(array_filter([
                    'LEADS_WEBHOOK_ENABLED=true' => config('site.leads.webhook_enabled') !== true,
                    'LEADS_WEBHOOK_URL' => ! $filled(config('site.leads.webhook_url')),
                    'LEADS_PROPERTY_WEBHOOK_URL' => ! $filled(config('site.leads.property_webhook_url')),
                ]));

                return [$missing === [], $missing ? 'missing: '.implode(', ', $missing) : ''];
            },
            'reCAPTCHA keys are set' => function () use ($filled) {
                $missing = array_keys(array_filter(['RECAPTCHA_SITE_KEY' => ! $filled(config('site.recaptcha.site_key')),
                    'RECAPTCHA_SECRET_KEY' => ! $filled(config('site.recaptcha.secret_key'))]));

                return [$missing === [], $missing ? 'missing: '.implode(', ', $missing) : ''];
            },
            'storage/ and bootstrap/cache/ are writable' => function () {
                $dirs = [storage_path('app'), storage_path('framework/cache'), storage_path('framework/sessions'),
                    storage_path('framework/views'), storage_path('logs'), base_path('bootstrap/cache')];
                $bad = array_filter($dirs, fn ($d) => ! $this->writable($d));

                return [$bad === [], $bad ? 'not writable: '.implode(', ', array_map(fn ($d) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $d), $bad)) : ''];
            },
            'Uploads folder contains no PHP files' => function () {
                $dir = (string) config('site.uploads.path');
                if (! is_dir($dir)) {
                    return [false, 'uploads folder missing'];
                }
                $found = 0;
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) {
                    $found += preg_match('/\.(php\d*|phtml|phar|pht|phps)$/i', $file->getFilename()) ? 1 : 0;
                }

                return [$found === 0, $found ? "$found PHP file(s) found: delete them" : ''];
            },
            'public/.htaccess exists' => fn () => [is_file(public_path('.htaccess')), ''],
            // Two-factor codes are emailed to the admin's own address (App\Auth\EmailCodeAuthentication); mail itself is checked above.
            'An admin user with two-factor by email exists' => function () {
                $ok = User::where('role', User::ROLE_ADMIN)->get()->contains(fn (User $u) => $u->hasEmailAuthentication());
                $shared = ! in_array(config('cache.default'), ['array', 'null'], true);

                return [$ok && $shared, $ok ? ($shared ? '' : 'CACHE_STORE must be shared (not array/null) for codes') : 'run php artisan admin:create'];
            },
        ];
    }

    /** Levels of the default log channel (a stack: of each of its channels). */
    private function logLevels(): array
    {
        $channel = (string) config('logging.default');
        $config = config("logging.channels.$channel", []);
        $names = ($config['driver'] ?? '') === 'stack' ? (array) ($config['channels'] ?? []) : [$channel];

        return array_values(array_map(fn ($n) => strtolower((string) config("logging.channels.$n.level", 'debug')), $names));
    }

    private function writable(string $dir): bool
    {
        if (! is_dir($dir) || ! is_writable($dir)) {
            return false;
        }
        $probe = $dir.DIRECTORY_SEPARATOR.'.launch-check-'.bin2hex(random_bytes(4));
        $ok = @file_put_contents($probe, 'ok') === 2;
        @unlink($probe);

        return $ok;
    }
}
