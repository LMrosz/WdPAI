<?php

declare(strict_types=1);

// Autoloader aplikacji (klasy App\…) oraz klas pomocniczych testów (Tests\…, katalog tests/).
require dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'Tests\\')) {
        return;
    }

    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen('Tests\\'))) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// Testy nie zależą od ciasteczek ani zmiennych środowiska serwera: język i strefa czasu są ustawione jawnie.
date_default_timezone_set('UTC');

// Teksty z panelu administratora zwykle są w bazie; w testach źródło jest puste, więc nic nie łączy się z PostgreSQL.
App\Service\SiteContent::useTexts(new Tests\Support\InMemorySiteTextRepository());
