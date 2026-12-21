<?php

namespace App\Http\Middleware;

use App\Support\Canonical;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permanent (301) normalisation of host, scheme and duplicate paths in ONE hop.
 *
 * Apache (public/.htaccess) already does this before PHP runs; this middleware is
 * the application-level safety net and is what the feature tests exercise.
 * Only GET/HEAD are redirected. Redirect hosts come from config, never from the
 * request, and the Location header never reflects the incoming Host header.
 */
class CanonicalRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $target = $this->target($request);

        return $target === null ? $next($request) : new RedirectResponse($target, 301);
    }

    private function target(Request $request): ?string
    {
        $uri = $request->getRequestUri();
        [$path, $query] = array_pad(explode('?', $uri, 2), 2, null);

        $normalised = $this->normalisePath($path);
        $changeOrigin = $this->needsOriginChange($request);

        if (! $changeOrigin && $normalised === $path) {
            return null;
        }

        $base = $changeOrigin ? rtrim((string) config('app.url'), '/') : '';

        return $base.$normalised.($query !== null && $query !== '' ? '?'.$query : '');
    }

    private function needsOriginChange(Request $request): bool
    {
        if (! Canonical::enabled()) {
            return false;
        }

        $host = strtolower($request->getHost());

        if (in_array($host, array_map('strtolower', config('site.redirect_hosts')), true)) {
            return true;
        }

        // Canonical host reached over plain HTTP while APP_URL is HTTPS.
        return $host === strtolower((string) config('site.canonical_host'))
            && ! $request->isSecure()
            && str_starts_with((string) config('app.url'), 'https://');
    }

    private function normalisePath(string $path): string
    {
        // /index.php and /index.php/{path}  ->  /  and /{path}
        if ($path === '/index.php') {
            $path = '/';
        } elseif (str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php'));
        }

        // Trailing slash (except the root).
        if ($path !== '/') {
            $path = rtrim($path, '/');
            $path = $path === '' ? '/' : $path;
        }

        return config('site.path_redirects')[$path] ?? $path;
    }
}
