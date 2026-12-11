<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Potwierdzona rezerwacja, o której trzeba przypomnieć gościowi (adresat, termin, liczba miejsc i kwota rezerwacji w walucie z chwili rezerwacji).
 * Locale to język konta gościa: w nim powstaje wiadomość, a nazwa degustacji jest już przetłumaczona.
 */
final readonly class TastingReminder
{
    public function __construct(
        public int $reservationId,
        public string $email,
        public string $userName,
        public int $seats,
        public TastingSession $session,
        public string $locale = 'pl',
        public string $totalAmount = '0.00',
        public Currency $currency = new Currency(Currency::BASE_CODE, 'zł', '1'),
    ) {
    }
}
