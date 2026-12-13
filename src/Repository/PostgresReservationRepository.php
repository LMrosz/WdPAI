<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\ReservationException;
use App\Model\Currency;
use App\Model\Reservation;
use PDO;

/**
 * Rezerwacje z PostgreSQL. Cały SQL dotyczący tabeli reservations jest tutaj.
 *
 * Rezerwacja to transakcja. Limit miejsc nie da się zapisać w CHECK (zależy od innych wierszy),
 * więc pilnuje go blokada: SELECT ... FOR UPDATE na wierszu terminu ustawia równoległe rezerwacje
 * tego samego terminu w kolejce, a każda z nich liczy zajęte miejsca dopiero po zdobyciu blokady.
 * Bez blokady dwie osoby mogłyby jednocześnie zobaczyć „zostało 2 miejsca” i obie je zająć.
 *
 * Rezerwacja zapisuje też migawkę ceny (database/10): cenę degustacji w PLN, wybraną walutę i jej kurs z tej samej
 * transakcji. Kwotę w walucie rezerwacji liczy baza (reservations.total_amount), a odczyt dołącza symbol waluty.
 */
final class PostgresReservationRepository implements ReservationRepositoryInterface
{
    use RunsInTransaction;

    /** Odczyt rezerwacji razem z symbolem waluty (JOIN currencies); kurs i cena pochodzą z migawki w wierszu rezerwacji. */
    private const SELECT = 'SELECT r.id, r.user_id, r.session_id, r.seats, r.status, r.created_at,
            r.price_per_person_pln, r.rate_per_pln, r.total_amount, r.currency_code, c.symbol AS currency_symbol
        FROM reservations r
        JOIN currencies c ON c.code = r.currency_code';

    public function __construct(private readonly PDO $database)
    {
    }

    public function book(int $userId, int $sessionId, int $seats, string $currencyCode = Currency::BASE_CODE): Reservation
    {
        return $this->inTransaction(
            fn (): Reservation => $this->bookInTransaction($userId, $sessionId, $seats, $currencyCode)
        );
    }

    public function cancel(int $reservationId, int $userId): Reservation
    {
        return $this->inTransaction(function () use ($reservationId, $userId): Reservation {
            $statement = $this->database->prepare(
                "UPDATE reservations SET status = 'cancelled', updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND user_id = :user AND status = 'confirmed'
                 RETURNING id"
            );
            $statement->execute(['id' => $reservationId, 'user' => $userId]);
            $row = $statement->fetch();

            if ($row === false) {
                throw new ReservationException('reservation_not_found');
            }

            return $this->fetch((int) $row['id']);
        });
    }

    public function findConfirmedByUser(int $userId): array
    {
        $statement = $this->database->prepare(
            self::SELECT . "
             JOIN tasting_sessions s ON s.id = r.session_id
             WHERE r.user_id = :user AND r.status = 'confirmed' AND s.starts_at >= CURRENT_TIMESTAMP"
        );
        $statement->execute(['user' => $userId]);

        $reservations = [];

        foreach ($statement->fetchAll() as $row) {
            $reservation = $this->mapRow($row);
            $reservations[$reservation->sessionId] = $reservation;
        }

        return $reservations;
    }

    /** Kroki rezerwacji; wywoływane wewnątrz transakcji z book(). */
    private function bookInTransaction(int $userId, int $sessionId, int $seats, string $currencyCode): Reservation
    {
        $session = $this->lockBookableSession($sessionId, $seats);
        $existing = $this->findExisting($userId, $sessionId);

        if ($existing !== false && $existing['status'] === 'confirmed') {
            throw new ReservationException('already_booked');
        }

        if ($this->confirmedSeats($sessionId) + $seats > (int) $session['seats_total']) {
            throw new ReservationException('not_enough_seats');
        }

        // migawka kursu z tej samej transakcji; waluta spoza słownika oznacza złotego (kurs 1)
        $currency = $this->currency($currencyCode);
        $values = [
            'seats' => $seats,
            'price' => $session['price_per_person'],
            'currency' => $currency->code,
            'rate' => $currency->ratePerPln,
        ];

        $id = $existing === false
            ? $this->insertReservation($userId, $sessionId, $values)
            : $this->reviveReservation((int) $existing['id'], $values);

        return $this->fetch($id);
    }

    /**
     * Blokuje wiersz terminu (kolejne rezerwacje tego terminu czekają na zakończenie tej transakcji)
     * i sprawdza, czy termin istnieje, jest w przyszłości i mieści grupę.
     *
     * @return array<string, mixed>
     */
    private function lockBookableSession(int $sessionId, int $seats): array
    {
        $statement = $this->database->prepare(
            'SELECT s.seats_total, s.starts_at > CURRENT_TIMESTAMP AS is_upcoming, LEAST(t.max_group_size, 12) AS max_seats,
                    t.price_per_person
             FROM tasting_sessions s
             JOIN tastings t ON t.id = s.tasting_id
             WHERE s.id = :session
             FOR UPDATE OF s'
        );
        $statement->execute(['session' => $sessionId]);
        $session = $statement->fetch();

        if ($session === false) {
            throw new ReservationException('session_not_found');
        }

        if (!filter_var($session['is_upcoming'], FILTER_VALIDATE_BOOLEAN)) {
            throw new ReservationException('session_past');
        }

        if ($seats > (int) $session['max_seats']) {
            throw new ReservationException('group_too_large');
        }

        return $session;
    }

    /** @return array{id: int|string, status: string}|false */
    private function findExisting(int $userId, int $sessionId): array|false
    {
        $statement = $this->database->prepare(
            'SELECT id, status FROM reservations WHERE user_id = :user AND session_id = :session'
        );
        $statement->execute(['user' => $userId, 'session' => $sessionId]);

        return $statement->fetch();
    }

    private function confirmedSeats(int $sessionId): int
    {
        $statement = $this->database->prepare(
            "SELECT COALESCE(SUM(seats), 0) FROM reservations WHERE session_id = :session AND status = 'confirmed'"
        );
        $statement->execute(['session' => $sessionId]);

        return (int) $statement->fetchColumn();
    }

    /** @param array{seats: int, price: mixed, currency: string, rate: mixed} $values */
    private function insertReservation(int $userId, int $sessionId, array $values): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO reservations (user_id, session_id, seats, price_per_person_pln, currency_code, rate_per_pln)
             VALUES (:user, :session, :seats, :price, :currency, :rate)
             RETURNING id'
        );
        $statement->execute($values + ['user' => $userId, 'session' => $sessionId]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Użytkownik anulował wcześniej tę rezerwację, a UNIQUE (user_id, session_id) pozwala na jeden wiersz;
     * to nowa rezerwacja, więc przypomnienie o terminie ma znów być wysłane (reminder_sent_at = NULL).
     *
     * @param array{seats: int, price: mixed, currency: string, rate: mixed} $values
     */
    private function reviveReservation(int $id, array $values): int
    {
        $statement = $this->database->prepare(
            "UPDATE reservations SET seats = :seats, status = 'confirmed', created_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP, reminder_sent_at = NULL,
                    price_per_person_pln = :price, currency_code = :currency, rate_per_pln = :rate
             WHERE id = :id
             RETURNING id"
        );
        $statement->execute($values + ['id' => $id]);

        return (int) $statement->fetchColumn();
    }

    /** Waluta ze słownika (kurs aktualny w tej transakcji) albo złoty, gdy kodu nie ma w tabeli currencies. */
    private function currency(string $code): Currency
    {
        $statement = $this->database->prepare('SELECT code, symbol, rate_per_pln FROM currencies WHERE code = :code');
        $statement->execute(['code' => strtoupper($code)]);
        $row = $statement->fetch();

        return $row === false
            ? Currency::base()
            : new Currency((string) $row['code'], (string) $row['symbol'], (string) $row['rate_per_pln']);
    }

    /** Rezerwacja po id (z kwotą policzoną przez bazę); wywoływane wewnątrz transakcji po zapisie. */
    private function fetch(int $id): Reservation
    {
        $statement = $this->database->prepare(self::SELECT . ' WHERE r.id = :id');
        $statement->execute(['id' => $id]);

        return $this->mapRow($statement->fetch());
    }

    /** @param array<string, mixed> $row */
    private function mapRow(array $row): Reservation
    {
        return new Reservation(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            sessionId: (int) $row['session_id'],
            seats: (int) $row['seats'],
            status: (string) $row['status'],
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
            currency: new Currency((string) $row['currency_code'], (string) $row['currency_symbol'], (string) $row['rate_per_pln']),
            pricePerPersonPln: (string) $row['price_per_person_pln'],
            totalAmount: (string) $row['total_amount'],
        );
    }
}
