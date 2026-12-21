<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Renders a configured legal value, or a visible placeholder when it is still unknown. */
class Legal
{
    public static function value(string $key, string $label): HtmlString
    {
        $v = config("legal.$key");

        return filled($v)
            ? new HtmlString(e($v))
            : self::confirm($label);
    }

    public static function confirm(string $text): HtmlString
    {
        return new HtmlString('<mark class="rounded bg-amber-100 px-1 font-bold text-amber-900">[ДА СЕ ПОТВЪРДИ: '.e($text).']</mark>');
    }
}
