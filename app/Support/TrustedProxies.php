<?php

namespace App\Support;

use Illuminate\Http\Middleware\TrustProxies;

/** TRUSTED_PROXIES (config site.trusted_proxies) -> Laravel's TrustProxies middleware. Empty: trust no proxy. */
class TrustedProxies
{
    public static function apply(?string $setting): void
    {
        $setting = trim((string) $setting);
        if ($setting === '') {
            TrustProxies::flushState();

            return;
        }
        TrustProxies::at($setting === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $setting)))));
    }
}
