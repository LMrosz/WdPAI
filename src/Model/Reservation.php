<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Rezerwacja miejsc w terminie degustacji (wiersz tabeli reservations). Cena, waluta i kurs są migawką z chwili
 * rezerwacji, więc $totalAmount (kwota w walucie rezerwacji, liczona przez bazę) nie zmienia się po zmianie cennika
 * ani kursu. Kurs jest w $currency, a $pricePerPersonPln to cena degustacji za osobę w złotych.
 */
final readonly class Reservation
{
    public function __construct(
        public int $id,
        public int $userId,
        public int $sessionId,
        public int $seats,
        public string $status,
        public \DateTimeImmutable $createdAt,
        public Currency $currency = new Currency(Currency::BASE_CODE, 'zł', '1'),
        public string $pricePerPersonPln = '0.00',
        public string $totalAmount = '0.00',
    ) {
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
}
