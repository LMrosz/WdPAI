<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\NotFoundException;
use App\Service\Locale;
use App\Service\Session;

final class LanguageController extends AppController
{
    /**
     * GET /language/{code}?return=/ścieżka — zapamiętuje język w ciasteczku i wraca na stronę, z której
     * przyszedł użytkownik. Zmiana języka nie zmienia danych na serwerze, więc wystarcza GET (działa
     * także bez JavaScriptu). Nieznany kod to 404.
     */
    public function switch(string $code): void
    {
        if (!Locale::isSupported($code)) {
            throw new NotFoundException('Unsupported language: ' . $code);
        }

        Locale::remember($code);

        // zalogowany użytkownik zmienia też język konta, więc przypomnienia z CRON przyjdą w tym języku
        $user = Session::user();

        if ($user !== null) {
            $this->users()->changeLocale((int) $user['id'], $code);
        }

        $this->redirect(Locale::safeReturnPath($_GET['return'] ?? null));
    }
}
