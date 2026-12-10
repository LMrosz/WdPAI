<?php

declare(strict_types=1);

namespace App\Model;

use App\Service\Formatter;
use App\Service\SiteContent;

/**
 * Oferta degustacji razem z winami, które się w niej pojawiają, i najbliższymi terminami.
 * Cena jest gotowym napisem do wyświetlenia (jak w Wine), np. "90 zł" albo "PLN 90".
 */
final readonly class Tasting
{
    /**
     * @param list<TastedWine>     $wines
     * @param list<TastingSession> $sessions
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $description,
        public int $durationMinutes,
        public int $maxGroupSize,
        public string $pricePerPerson,
        public ?string $badge = null,
        public array $wines = [],
        public array $sessions = [],
    ) {
    }

    /** Czas trwania w języku interfejsu: "45 min", "1,5 godziny", "2 godziny" (PL) albo "2 hours" (EN). */
    public function durationLabel(?SiteContent $content = null): string
    {
        return Formatter::duration($this->durationMinutes, $content);
    }
}
