<?php

namespace App\Support\Env;

use Dotenv\Parser\Parser;

/** Checks that an env file parses. Reports only line numbers and key names, never a value. */
class EnvFile
{
    /** null when the file parses (or does not exist); otherwise e.g. "line 12: MAIL_FROM_NAME". */
    public static function problem(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }
        $text = (string) file_get_contents($path);
        $parser = new Parser;
        try {
            $parser->parse($text);

            return null;
        } catch (\Throwable) {
        }
        $bad = [];
        foreach (preg_split('/\r\n|\n|\r/', $text) as $i => $line) {
            try {
                $parser->parse($line);
            } catch (\Throwable) {
                $key = preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_.]*)\s*=/', $line, $m) ? $m[1] : 'no key';
                $bad[] = 'line '.($i + 1).': '.$key;
            }
        }

        // a value spread over several lines can fail as a whole without one bad line on its own
        return $bad ? implode('; ', $bad) : 'does not parse (multi-line value?)';
    }
}
