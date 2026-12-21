<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps the inquiry endpoints dark (404) until the feature is switched on. */
class EnsureInquiriesEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('inquiries.enabled'), 404);

        return $next($request);
    }
}
