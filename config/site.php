<?php

// Site-specific values that must never be hard-coded in views or classes.
// Every value comes from .env; empty values simply omit the related markup/snippet.

$digits = fn (?string $v) => preg_replace('/[^0-9+]/', '', (string) $v);

return [

    'contact' => [
        'phone_primary' => env('SITE_PHONE_PRIMARY', ''),          // footer "PHONE 1"
        'phone_primary_tel' => $digits(env('SITE_PHONE_PRIMARY', '')),
        'phone_secondary' => env('SITE_PHONE_SECONDARY', ''),      // footer "PHONE 2"
        'phone_secondary_tel' => $digits(env('SITE_PHONE_SECONDARY', '')),
        'email' => env('SITE_EMAIL', ''),
        'privacy_email' => env('SITE_PRIVACY_EMAIL', ''),          // contact address in the privacy policy text
        'whatsapp' => preg_replace('/\D/', '', (string) env('SITE_WHATSAPP', '')), // digits only, for wa links
    ],

    'tracking' => [
        'gtm_id' => env('GTM_ID', ''),                              // <head> container
        'gtm_noscript_id' => env('GTM_NOSCRIPT_ID', env('GTM_ID', '')), // live site uses a different ID here
        'google_tag_id' => env('GOOGLE_TAG_ID', ''),                // former Site Kit gtag (GT-…)
        'meta_pixel_id' => env('META_PIXEL_ID', ''),
        'google_ads_conversion' => env('GOOGLE_ADS_CONVERSION', ''), // AW-…/label (thank-you page)
        'tawk_property' => env('TAWK_PROPERTY_ID', ''),             // "<property>/<widget>"
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
    ],

    'forms' => [
        // Replaces the ipify/ipapi.co geo lookup: the phone field is prefilled with this country's code.
        'default_dial_code' => env('FORMS_DEFAULT_DIAL_CODE', '+92'),
    ],

    'leads' => [
        'notify_to' => array_filter(array_map('trim', explode(',', (string) env('LEADS_NOTIFY_TO', '')))),
        'webhook_url' => env('LEADS_WEBHOOK_URL', ''),
        'property_webhook_url' => env('LEADS_PROPERTY_WEBHOOK_URL', ''),
        // The CRM (Make.com) webhook is called only when this is true: off by default so local and staging
        // test leads never reach the real CRM. Production sets it (launch:check fails otherwise).
        'webhook_enabled' => filter_var(env('LEADS_WEBHOOK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    ],


    // Admin panel (Filament) URL path. Empty, invalid or reserved -> "lahoresky-admin" (see admin_path();
    // `php artisan admin:create` prints the URL). Production must set ADMIN_PATH (launch:check fails otherwise).
    // Logins are rate limited per IP and per IP+email; two-factor codes are emailed (AdminPanelProvider).
    'admin' => [
        'path' => env('ADMIN_PATH', ''),
        'default_path' => 'lahoresky-admin',
    ],

    // Media library uploads: same place and URL scheme as WordPress (/wp-content/uploads/YYYY/MM/). Images only,
    // re-encoded on upload (no metadata, no embedded payloads). PHP's upload_max_filesize / post_max_size must allow
    // max_kb on the server.
    'uploads' => [
        'path' => public_path('wp-content/uploads'),
        'max_kb' => 5120,
        'max_pixels' => 30_000_000,
        'max_side' => 8000,
    ],

    // Facebook app key used in the blog "share" login-redirect links (was hard-coded in blog-page.php).
    'share' => [
        'facebook_app_id' => env('FACEBOOK_SHARE_APP_ID', ''),
    ],

    // Reverse proxies / load balancer / CDN in front of the app, whose X-Forwarded-* headers are believed
    // (client IP for rate limits and logs, HTTPS detection). Comma-separated IPs or CIDR ranges, or "*" for
    // "whatever connects to PHP" (only when PHP is reachable through the proxy alone). Empty: trust none.
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
];
