<?php

namespace App\Support;

/** Small helpers for the SEO copy in config/service_pages.php. */
class Content
{
    /**
     * Escape the text, then turn "[[slug|anchor]]" into an internal link.
     * "slug" is a service slug, "contact" or "gallery"; unknown slugs stay plain text.
     */
    public static function html(string $text): string
    {
        $escaped = e($text);

        return preg_replace_callback('/\[\[([a-z0-9-]+)\|([^\]]+)\]\]/u', function (array $m) {
            $url = self::url($m[1]);

            return $url === null
                ? $m[2]
                : '<a href="'.e($url).'" class="font-bold text-navy underline decoration-brand/50 underline-offset-2 hover:text-brand">'.$m[2].'</a>';
        }, $escaped);
    }

    /** Plain text without link markup (for word counts and meta checks). */
    public static function plain(string $text): string
    {
        return preg_replace('/\[\[([a-z0-9-]+)\|([^\]]+)\]\]/u', '$2', $text);
    }

    public static function url(string $target): ?string
    {
        return match (true) {
            $target === 'contact' => route('contact').'#inquiry',
            $target === 'gallery' => route('gallery'),
            isset(config('site.services')[$target]) => route('service', $target),
            default => null,
        };
    }

    /** Alt text for a gallery photo; falls back to the category label. */
    public static function alt(string $key): string
    {
        $alt = config('image_alts.'.$key);
        if ($alt) {
            return $alt;
        }
        $cat = explode('-', $key)[0];

        return (string) config("gallery.$cat.label", 'Снимка от обект');
    }
}
