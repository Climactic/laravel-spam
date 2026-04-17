<?php

$csv = static function (string $key, array $default = []): array {
    $raw = env($key);

    if (! is_string($raw) || trim($raw) === '') {
        return $default;
    }

    return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($v) => $v !== ''));
};

return [

    /*
    |--------------------------------------------------------------------------
    | Default Email Field
    |--------------------------------------------------------------------------
    |
    | The request field inspected by the `spam.email` middleware when no
    | parameter is supplied (e.g. `->middleware('spam.email')`).
    |
    */

    'default_field' => env('SPAM_DEFAULT_FIELD', 'email'),

    /*
    |--------------------------------------------------------------------------
    | Validation Message
    |--------------------------------------------------------------------------
    |
    | Message returned when an email is rejected by any of the spam rules or
    | by the middleware. Keep it deliberately vague — revealing which signal
    | triggered rejection helps spammers tune their inputs.
    |
    */

    'message' => env('SPAM_MESSAGE', 'This email address is not allowed. Please use a different one.'),

    /*
    |--------------------------------------------------------------------------
    | Blocked TLDs
    |--------------------------------------------------------------------------
    |
    | Email addresses ending in any of these top-level domains are rejected.
    | The Freenom-era freebies (.tk, .ml, .cf, .ga, .gq) are effectively
    | cost-free and dominate abusive registrations.
    |
    | Override via `SPAM_BLOCKED_TLDS` (comma-separated), e.g.
    | SPAM_BLOCKED_TLDS="tk,ml,cf,ga,gq,xyz"
    |
    */

    'blocked_tlds' => $csv('SPAM_BLOCKED_TLDS', [
        'tk',
        'ml',
        'cf',
        'ga',
        'gq',
    ]),

    /*
    |--------------------------------------------------------------------------
    | Blocked Domains
    |--------------------------------------------------------------------------
    |
    | Exact email domains to reject in addition to the disposable-email list.
    | Useful for one-off bad actors the community list hasn't caught yet.
    |
    | Override via `SPAM_BLOCKED_DOMAINS` (comma-separated).
    |
    */

    'blocked_domains' => $csv('SPAM_BLOCKED_DOMAINS', []),

    /*
    |--------------------------------------------------------------------------
    | Disposable Email Detection
    |--------------------------------------------------------------------------
    |
    | Matches the email's domain against a bundled list sourced from
    | https://github.com/disposable/disposable-email-domains. The package
    | ships a snapshot; `php artisan spam:update` refreshes it from the
    | upstream source.
    |
    */

    'disposable' => [
        'enabled' => env('SPAM_DISPOSABLE_ENABLED', true),

        // Where the refreshed list is written by the update command. Falls
        // back to the bundled snapshot if this file is missing.
        'storage_path' => env(
            'SPAM_DISPOSABLE_STORAGE_PATH',
            storage_path('app/laravel-spam/disposable-domains.json')
        ),

        // Upstream source for the update command.
        'source_url' => env(
            'SPAM_DISPOSABLE_SOURCE_URL',
            'https://cdn.jsdelivr.net/gh/disposable/disposable-email-domains@master/domains.json'
        ),

        // How long the in-memory domain map is cached. null = forever.
        'cache_ttl' => env('SPAM_DISPOSABLE_CACHE_TTL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stop Forum Spam
    |--------------------------------------------------------------------------
    |
    | Looks up the email against the stopforumspam.com API. The check is
    | fail-open: if the API is unreachable the email is considered clean and
    | the exception is reported via `report()`. No API key is required —
    | lookups are anonymous and this package does not submit reports.
    |
    */

    'stopforumspam' => [
        'enabled' => env('STOPFORUMSPAM_ENABLED', true),

        // Minimum appearance count before an email counts as spam.
        'frequency' => (int) env('STOPFORUMSPAM_FREQUENCY', 3),

        // How long API responses are cached per email.
        'cache_ttl' => (int) env('STOPFORUMSPAM_CACHE_TTL', 3600),

        // Request timeout in seconds.
        'timeout' => (int) env('STOPFORUMSPAM_TIMEOUT', 5),
    ],

];
