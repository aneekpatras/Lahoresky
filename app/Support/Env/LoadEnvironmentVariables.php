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
    public static ?array $argv = null; // tests only; otherwise $_SERVER['argv']

    public static function tolerant(): bool
    {
        $argv = self::$argv ?? ($_SERVER['argv'] ?? []);

        return PHP_SAPI === 'cli' && ($argv[1] ?? null) === 'launch:check';
    }

    protected function writeErrorAndDie(InvalidFileException $e)
    {
        if (self::tolerant()) {
            return;
        }
        parent::writeErrorAndDie($e);
    }
}
