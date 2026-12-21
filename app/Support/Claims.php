<?php

namespace App\Support;

/** Single gate for unconfirmed marketing claims (see config/claims.php). */
class Claims
{
    public static function on(string $claim): bool
    {
        return (bool) config("claims.$claim", false);
    }

    /** Verifiable facts derived from the site's own content, plus any claim the owner has confirmed. Max $limit items. */
    public static function trust(int $limit = 4): array
    {
        $items = [];
        foreach (['experience', 'projects', 'warranty', 'free_inspection'] as $claim) {
            if (self::on($claim)) {
                $items[] = config("claims.values.$claim");
            }
        }

        $photos = collect(config('gallery'))->sum(fn ($c) => count($c['images']));

        $items[] = ['value' => (string) count(config('site.services')), 'label' => 'вида покривни услуги'];
        $items[] = ['value' => (intdiv($photos, 10) * 10).'+', 'label' => 'снимки от реални обекти'];
        $items[] = ['value' => (string) count(config('site.areas')), 'label' => 'населени места в региона'];
        $items[] = ['value' => 'Индивидуална', 'label' => 'оферта за вашия обект'];

        return array_slice($items, 0, $limit);
    }

    /** Process steps; 'text_free' replaces 'text' when free inspection is confirmed. */
    public static function process(): array
    {
        return array_map(function ($step) {
            if (isset($step['text_free']) && self::on('free_inspection')) {
                $step['text'] = $step['text_free'];
            }
            unset($step['text_free']);

            return $step;
        }, config('site.process'));
    }

    /** FAQ items; items with a 'claim' key are dropped while that claim is off, 'a_free' replaces 'a' when free inspection is confirmed. */
    public static function faq(): array
    {
        $out = [];
        foreach (config('site.faq') as $item) {
            if (isset($item['claim']) && ! self::on($item['claim'])) {
                continue;
            }
            if (isset($item['a_free']) && self::on('free_inspection')) {
                $item['a'] = $item['a_free'];
            }
            unset($item['a_free'], $item['claim']);
            $out[] = $item;
        }

        return $out;
    }

    /** Free-inspection aware wording. */
    public static function inspectionCta(): string
    {
        return self::on('free_inspection') ? 'Заявете безплатен оглед' : 'Заявете оглед';
    }
}
