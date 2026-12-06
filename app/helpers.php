<?php

use App\Support\Localization;

if (! function_exists('lroute')) {
    /** route() theo ngôn ngữ hiện tại: lroute('games.show', $game) */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return Localization::route($name, $parameters, $locale, $absolute);
    }
}

if (! function_exists('jsonld')) {
    /**
     * Thẻ <script type="application/ld+json"> (Schema.org). Tự thêm "@context".
     * Dùng hàm này thay vì viết '@context' trong Blade: Blade (Laravel 12) coi "@context" là directive và làm hỏng JSON.
     */
    function jsonld(array $data): string
    {
        $json = json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return '<script type="application/ld+json">'.$json.'</script>';
    }
}
