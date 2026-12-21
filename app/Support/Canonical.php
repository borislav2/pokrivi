<?php

namespace App\Support;

/**
 * Single source of truth for the public (canonical) origin of the site.
 *
 * In production the origin is APP_URL (https://pokrivi-burgas.eu). Locally and in
 * unforced environments URLs follow the current request so development on any
 * host or port keeps working.
 */
class Canonical
{
    /** True when APP_URL must be used and its host is the configured canonical host. */
    public static function enabled(): bool
    {
        if (! config('site.force_canonical')) {
            return false;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && strtolower($host) === strtolower((string) config('site.canonical_host'));
    }

    /** Origin without a trailing slash, e.g. https://pokrivi-burgas.eu */
    public static function base(): string
    {
        return self::enabled()
            ? rtrim((string) config('app.url'), '/')
            : request()->getSchemeAndHttpHost();
    }

    /** Absolute canonical URL for a path. Never contains a query string. */
    public static function url(string $path = '/'): string
    {
        return self::base().'/'.ltrim($path, '/');
    }

    /** Canonical URL of the current request (path only, query/tracking stripped). */
    public static function current(): string
    {
        return self::url(request()->getPathInfo());
    }
}
