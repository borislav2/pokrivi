<?php

namespace App\Providers;

use App\Support\Canonical;
use App\Support\StructuredData;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Production: every generated URL (route(), url(), asset()) uses APP_URL,
        // whatever hostname the request arrived on.
        if (Canonical::enabled()) {
            URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }

        RateLimiter::for('inquiries', function (Request $request) {
            $message = 'Изпратихте твърде много запитвания. Моля, опитайте след малко или се обадете на '.config('site.phone').'.';
            $tooMany = fn () => redirect()->route('contact')->withErrors(['form' => $message])->withInput($request->except('photos'));

            return [
                Limit::perMinute(config('inquiries.rate_limit.per_minute'))->by($request->ip())->response($tooMany),
                Limit::perHour(config('inquiries.rate_limit.per_hour'))->by($request->ip())->response($tooMany),
            ];
        });

        View::composer('layouts.site', function ($view) {
            // Take the service from the route, not from view variables: other
            // pages loop over $service/$slug and would leak into the markup.
            $route = request()->route();
            $slug = $route?->getName() === 'service' ? (string) $route->parameter('slug') : null;
            $service = $slug !== null ? (config('site.services')[$slug] ?? null) : null;

            $view->with([
                'canonicalUrl' => Canonical::current(),
                'jsonLd' => StructuredData::json($route?->getName(), $service, $service ? $slug : null),
            ]);
        });
    }
}
