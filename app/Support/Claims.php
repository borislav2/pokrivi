<?php

namespace App\Support;

/** Single gate for unconfirmed marketing claims (see config/claims.php). */
class Claims
{
    public static function on(string $claim): bool
    {
        return (bool) config("claims.$claim", false);
    }

    /** Four plain benefits shown instead of statistics (wording to be confirmed by the owner). */
    public static function benefits(): array
    {
        return [
            ['icon' => 'pin', 'title' => 'Оглед на място', 'text' => self::on('free_inspection') ? 'Безплатно, при вас' : 'Оглеждаме покрива при вас'],
            ['icon' => 'chat', 'title' => 'Индивидуална оферта', 'text' => 'За вашия конкретен обект'],
            ['icon' => 'tiles', 'title' => 'Бургас и региона', 'text' => 'Работим и в околните градове'],
            ['icon' => 'frame', 'title' => 'Реални обекти', 'text' => 'Снимки от нашата работа'],
        ];
    }

    /** Numeric claims the owner has confirmed (empty by default). */
    public static function confirmed(): array
    {
        $items = [];
        foreach (['experience', 'projects', 'warranty', 'free_inspection'] as $claim) {
            if (self::on($claim)) {
                $items[] = config("claims.values.$claim");
            }
        }

        return $items;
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
