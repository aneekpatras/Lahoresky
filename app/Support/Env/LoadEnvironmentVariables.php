<?php

namespace App\Support\Env;

use Dotenv\Exception\InvalidFileException;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables as Base;

/**
 * Laravel's .env loader, except for `php artisan launch:check`: with an unparseable .env it goes on without the
 * file's values (no crash, and no part of a value printed), so the check can report it as one FAIL line.
 * Every other command and every web request still stops with Laravel's own error.
 */
class LoadEnvironmentVariables extends Base
{
    /**
     * Only `php artisan launch:check` (command name first, as artisan's own first argument). Web requests (any non-CLI
     * SAPI, including `artisan serve`'s cli-server), queue workers, every other command and any other PHP script stay strict.
     */
    public static function tolerant(?string $sapi = null, ?array $argv = null): bool
    {
        $sapi ??= PHP_SAPI;
        $argv ??= $_SERVER['argv'] ?? [];

        return $sapi === 'cli'
            && basename((string) ($argv[0] ?? '')) === 'artisan'
            && ($argv[1] ?? null) === 'launch:check';
    }

    protected function writeErrorAndDie(InvalidFileException $e)
    {
        if (self::tolerant()) {
            return;
        }
        parent::writeErrorAndDie($e);
    }
}
