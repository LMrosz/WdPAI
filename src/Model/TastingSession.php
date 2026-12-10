<?php

declare(strict_types=1);

namespace App\Model;

use App\Service\Formatter;
use App\Service\SiteContent;

/**
 * Termin degustacji z liczbą miejsc; zajęte miejsca to potwierdzone rezerwacje (widok
 * tasting_session_availability). $maxSeats to największa liczba osób w jednej rezerwacji.
 */
final readonly class TastingSession
{
    public function __construct(
        public int $id,
        public \DateTimeImmutable $startsAt,
        public int $seatsTotal,
        public int $seatsBooked,
        public int $tastingId = 0,
        public string $tastingName = '',
        public int $maxSeats = 12,
    ) {
    }

    public function seatsFree(): int
    {
        return max(0, $this->seatsTotal - $this->seatsBooked);
    }

    /** Data i godzina w czasie lokalnym winnicy, np. "5 grudnia 2026, 14:00" (PL) albo "December 5, 2026, 14:00" (EN). */
    public function startsAtLabel(?SiteContent $content = null): string
    {
        return Formatter::dateTime($this->startsAt, $content);
    }
}
