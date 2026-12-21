<?php

namespace App\Support;

/** Canonical, public, indexable pages only. Derived from config/site.php. */
class Sitemap
{
    /** @return list<array{loc: string, lastmod: ?string}> */
    public static function entries(): array
    {
        $paths = ['/', '/uslugi', '/galeria', '/about', '/contact'];
        foreach (array_keys(config('site.services')) as $slug) {
            $paths[] = '/uslugi/'.$slug;
        }

        $lastmod = config('site.lastmod', []);

        return array_map(fn (string $path) => [
            'loc' => Canonical::url($path),
            'lastmod' => $lastmod[$path] ?? null, // omitted when no accurate date is known
        ], $paths);
    }

    public static function xml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

        foreach (self::entries() as $entry) {
            $xml .= '  <url>'.PHP_EOL
                .'    <loc>'.htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'.PHP_EOL;
            if ($entry['lastmod'] !== null) {
                $xml .= '    <lastmod>'.$entry['lastmod'].'</lastmod>'.PHP_EOL;
            }
            $xml .= '  </url>'.PHP_EOL;
        }

        return $xml.'</urlset>'.PHP_EOL;
    }
}
