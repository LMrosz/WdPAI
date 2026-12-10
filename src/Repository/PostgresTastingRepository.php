<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\TastedWine;
use App\Model\Tasting;
use App\Model\TastingSession;
use App\Service\Formatter;
use App\Service\Locale;
use PDO;

/**
 * Degustacje z PostgreSQL. Trzy zapytania zamiast jednego z powielonymi wierszami
 * (wina i terminy mnożyłyby się nawzajem): degustacje, ich wina (JOIN tasting_wines → wines)
 * oraz terminy z widoku tasting_session_availability, który liczy zajęte miejsca
 * (LEFT JOIN reservations + GROUP BY) w jednym miejscu, także dla rezerwacji.
 *
 * Nazwy i opisy są w wersji podstawowej (polskiej) w tabelach tastings i wines, a tłumaczenia w
 * tasting_translations i wine_translations; odczyt bierze język bieżącego żądania pole po polu (COALESCE),
 * więc brakujące tłumaczenie zostawia tekst polski.
 */
final class PostgresTastingRepository implements TastingRepositoryInterface
{
    /** Pierwszy parametr pozycyjny to język (LEFT JOIN z tłumaczeniami nazw degustacji). */
    private const SESSION_SELECT = 'SELECT v.session_id, v.tasting_id, COALESCE(tt.name, v.tasting_name) AS tasting_name,
        v.starts_at, v.seats_total, v.seats_booked, v.max_seats
        FROM tasting_session_availability v
        LEFT JOIN tasting_translations tt ON tt.tasting_id = v.tasting_id AND tt.locale = ?';

    public function __construct(private readonly PDO $database)
    {
    }

    public function findAll(): array
    {
        $statement = $this->database->prepare(
            'SELECT t.id, COALESCE(tt.name, t.name) AS name, COALESCE(tt.badge, t.badge) AS badge,
                    COALESCE(tt.description, t.description) AS description,
                    t.duration_minutes, t.max_group_size, t.price_per_person
             FROM tastings t
             LEFT JOIN tasting_translations tt ON tt.tasting_id = t.id AND tt.locale = ?
             ORDER BY t.id'
        );
        $statement->execute([Locale::current()]);
        $rows = $statement->fetchAll();

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $wines = $this->loadWines($ids);
        $sessions = $this->loadSessions($ids);
        $tastings = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $tastings[] = new Tasting(
                id: $id,
                name: $row['name'],
                description: $row['description'],
                durationMinutes: (int) $row['duration_minutes'],
                maxGroupSize: (int) $row['max_group_size'],
                pricePerPerson: Formatter::price((string) $row['price_per_person']),
                badge: $row['badge'],
                wines: $wines[$id] ?? [],
                sessions: $sessions[$id] ?? [],
            );
        }

        return $tastings;
    }

    /**
     * @param list<int> $tastingIds
     * @return array<int, list<TastedWine>>
     */
    private function loadWines(array $tastingIds): array
    {
        if ($tastingIds === []) {
            return [];
        }

        $statement = $this->database->prepare(
            'SELECT tw.tasting_id, w.id, COALESCE(wt.name, w.name) AS name, w.vintage
             FROM tasting_wines tw
             JOIN wines w ON w.id = tw.wine_id
             LEFT JOIN wine_translations wt ON wt.wine_id = w.id AND wt.locale = ?
             WHERE tw.tasting_id IN (' . $this->placeholders($tastingIds) . ')
             ORDER BY tw.tasting_id, w.id'
        );
        $statement->execute([Locale::current(), ...$tastingIds]);

        $wines = [];

        foreach ($statement->fetchAll() as $row) {
            $title = trim($row['name'] . ' ' . ($row['vintage'] ?? ''));
            $wines[(int) $row['tasting_id']][] = new TastedWine((int) $row['id'], $title);
        }

        return $wines;
    }

    /**
     * Tylko przyszłe terminy, z widoku tasting_session_availability (zajęte miejsca to suma
     * miejsc z potwierdzonych rezerwacji).
     *
     * @param list<int> $tastingIds
     * @return array<int, list<TastingSession>>
     */
    private function loadSessions(array $tastingIds): array
    {
        if ($tastingIds === []) {
            return [];
        }

        $statement = $this->database->prepare(
            self::SESSION_SELECT . '
             WHERE v.tasting_id IN (' . $this->placeholders($tastingIds) . ')
               AND v.starts_at >= CURRENT_TIMESTAMP
             ORDER BY v.starts_at'
        );
        $statement->execute([Locale::current(), ...$tastingIds]);

        $sessions = [];

        foreach ($statement->fetchAll() as $row) {
            $sessions[(int) $row['tasting_id']][] = $this->mapSession($row);
        }

        return $sessions;
    }

    public function findUpcomingSessions(): array
    {
        $statement = $this->database->prepare(
            self::SESSION_SELECT . '
             WHERE v.starts_at >= CURRENT_TIMESTAMP
             ORDER BY v.starts_at, v.session_id'
        );
        $statement->execute([Locale::current()]);
        $rows = $statement->fetchAll();

        return array_map($this->mapSession(...), $rows);
    }

    public function findSession(int $sessionId): ?TastingSession
    {
        $statement = $this->database->prepare(self::SESSION_SELECT . ' WHERE v.session_id = ?');
        $statement->execute([Locale::current(), $sessionId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapSession($row);
    }

    /** @param array<string, mixed> $row wiersz widoku tasting_session_availability */
    private function mapSession(array $row): TastingSession
    {
        return new TastingSession(
            id: (int) $row['session_id'],
            startsAt: new \DateTimeImmutable((string) $row['starts_at']),
            seatsTotal: (int) $row['seats_total'],
            seatsBooked: (int) $row['seats_booked'],
            tastingId: (int) $row['tasting_id'],
            tastingName: (string) $row['tasting_name'],
            maxSeats: (int) $row['max_seats'],
        );
    }

    /** @param list<int> $values */
    private function placeholders(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
