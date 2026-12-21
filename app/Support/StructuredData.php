<?php

namespace App\Support;

/**
 * Builds schema.org JSON-LD in PHP so Blade never sees "@context"/"@type"
 * (Blade treats "@context" as a directive and corrupted the previous output).
 *
 * Only facts already published on the site are used: name, URL, phone, e-mail,
 * city, service names/descriptions and images. No address, coordinates, hours,
 * ratings, reviews, prices, experience or warranty values are emitted.
 */
class StructuredData
{
    private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR;

    /**
     * @param  array<string, mixed>|null  $service  entry from config('site.services')
     */
    public static function json(?string $routeName, ?array $service = null, ?string $slug = null): string
    {
        return json_encode(self::document($routeName, $service, $slug), self::FLAGS);
    }

    /** @return array<string, mixed> */
    public static function document(?string $routeName, ?array $service = null, ?string $slug = null): array
    {
        $graph = [self::organization(), self::website()];

        if ($service !== null && $slug !== null) {
            $graph[] = self::service($service, $slug);
            $graph[] = self::breadcrumbs([
                ['Начало', Canonical::url('/')],
                ['Услуги', Canonical::url('/uslugi')],
                [$service['title'], Canonical::url('/uslugi/'.$slug)],
            ], Canonical::url('/uslugi/'.$slug));
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    public static function organizationId(): string
    {
        return Canonical::url('/').'#organization';
    }

    private static function city(): array
    {
        return ['@type' => 'City', 'name' => config('site.city')];
    }

    private static function organization(): array
    {
        return [
            '@type' => 'RoofingContractor',
            '@id' => self::organizationId(),
            'name' => config('site.name'),
            'url' => Canonical::url('/'),
            'image' => Canonical::url('/images/og-default.jpg'),
            'logo' => Canonical::url('/images/logo-mark.png'),
            'telephone' => config('site.phone_href'),
            'email' => config('site.email'),
            'areaServed' => self::city(),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => config('site.city'),
                'addressCountry' => 'BG',
            ],
        ];
    }

    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => Canonical::url('/').'#website',
            'url' => Canonical::url('/'),
            'name' => config('site.name'),
            'inLanguage' => 'bg',
            'publisher' => ['@id' => self::organizationId()],
        ];
    }

    private static function service(array $service, string $slug): array
    {
        $url = Canonical::url('/uslugi/'.$slug);

        return [
            '@type' => 'Service',
            '@id' => $url.'#service',
            'name' => $service['title'],
            'serviceType' => $service['title'],
            'description' => $service['short_description'],
            'url' => $url,
            'image' => Canonical::url('/images/'.$service['cover'].'.jpg'),
            'provider' => ['@id' => self::organizationId()],
            'areaServed' => self::city(),
        ];
    }

    /** @param  list<array{0: string, 1: string}>  $items */
    private static function breadcrumbs(array $items, string $pageUrl): array
    {
        $list = [];
        foreach ($items as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }

        return ['@type' => 'BreadcrumbList', '@id' => $pageUrl.'#breadcrumb', 'itemListElement' => $list];
    }
}
