<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\NotFoundException;
use App\Service\CurrencyContext;
use App\Service\Locale;

final class CurrencyController extends AppController
{
    /**
     * GET /currency/{code}?return=/ścieżka — zapamiętuje walutę cen w ciasteczku i wraca na stronę, z której
     * przyszedł użytkownik (tak samo jak /language/{code}). Kod to waluta ze słownika (PLN, EUR, USD…),
     * bez względu na wielkość liter; nieznany kod to 404. Zmiana waluty nie zmienia danych, więc wystarcza GET.
     */
    public function switch(string $code): void
    {
        $currency = CurrencyContext::find($code)
            ?? throw new NotFoundException('Unsupported currency: ' . $code);

        CurrencyContext::remember($currency);

        $this->redirect(Locale::safeReturnPath($_GET['return'] ?? null));
    }
}
