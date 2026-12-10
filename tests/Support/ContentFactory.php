<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Service\SiteContent;

/** Katalogi tekstów z prawdziwych plików config/content*.php, więc testy sprawdzają to, co widzi użytkownik. */
final class ContentFactory
{
    public static function for(string $locale): SiteContent
    {
        return SiteContent::forLocale(dirname(__DIR__, 2) . '/config', $locale);
    }
}
