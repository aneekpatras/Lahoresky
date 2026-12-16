<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Server-side reCAPTCHA v2 check (live only checked it in the browser). The secret comes from .env. */
class Recaptcha
{
    public function enabled(): bool
    {
        return (string) config('site.recaptcha.secret_key') !== '';
    }

    public function verify(?string $token, ?string $ip): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        try {
            $r = Http::asForm()->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('site.recaptcha.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return $r->ok() && $r->json('success') === true;
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA verification failed: '.$e->getMessage());

            return false;
        }
    }
}
