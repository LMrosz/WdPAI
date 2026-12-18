<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\WineData;
use App\Exception\DuplicateWineException;
use App\Model\Wine;
use App\Service\Formatter;
use App\Service\Locale;
use PDO;
use PDOException;

/**
 * Wina z PostgreSQL (tabele wines i wine_pairings). Cały SQL dotyczący win jest tutaj,
 * a dane opuszczają repozytorium jako obiekty Wine.
 *
 * Teksty win są w wersji podstawowej (polskiej) w tabeli wines, a tłumaczenia w wine_translations.
 * Odczyt dla widoków bierze tłumaczenie w języku bieżącego żądania pole po polu (COALESCE),
 * więc pole bez tłumaczenia zostaje po polsku. Formularz edycji pracuje na wersji w języku interfejsu:
 * po polsku na wersji podstawowej, w innym języku na tłumaczeniu (teksty i potrawy), a pola wspólne
 * dla wszystkich języków (rodzaj, rocznik, alkohol, cena, zdjęcie) zawsze zapisuje w tabeli wines.
 *
 * Wine przechowuje ceny i moc jako gotowe napisy do wyświetlenia („165 zł”, „13,5%”),
 * więc repozytorium składa je z liczb z bazy przy odczycie. Zapis przyjmuje DTO WineData
 * z wartościami liczbowymi, bez id; zwracana jest encja Wine odczytana z bazy.
 */
final class PostgresWineRepository implements WineRepositoryInterface, WineWriterInterface
{
    use RunsInTransaction;

    private const UNIQUE_VIOLATION = '23505';

    /** Zapytanie dla widoków: wersja podstawowa z nałożonym tłumaczeniem (parametr :locale). */
    private const LOCALIZED_SELECT = 'SELECT w.id, COALESCE(t.name, w.name) AS name, w.category,
        COALESCE(t.type, w.type) AS type, COALESCE(t.grape, w.grape) AS grape, w.vintage, w.abv,
        COALESCE(t.award, w.award) AS award, COALESCE(t.notes, w.notes) AS notes,
        COALESCE(t.story, w.story) AS story, COALESCE(t.aroma, w.aroma) AS aroma,
        COALESCE(t.palate, w.palate) AS palate, COALESCE(t.finish, w.finish) AS finish,
        COALESCE(t.serving, w.serving) AS serving, COALESCE(t.cellaring, w.cellaring) AS cellaring,
        w.price, w.image_path, to_json(t.pairings) AS pairings_json
        FROM wines w
        LEFT JOIN wine_translations t ON t.wine_id = w.id AND t.locale = :locale';

    public function __construct(private readonly PDO $database)
    {
    }

    public function findAll(?string $category = null): array
    {
        if ($category === null) {
            $statement = $this->database->prepare(self::LOCALIZED_SELECT . ' ORDER BY w.id');
            $statement->execute(['locale' => Locale::current()]);
        } else {
            $statement = $this->database->prepare(
                self::LOCALIZED_SELECT . ' WHERE w.category = :category ORDER BY w.id'
            );
            $statement->execute(['locale' => Locale::current(), 'category' => $category]);
        }

        return $this->mapRows($statement->fetchAll());
    }

    public function findById(int $id): ?Wine
    {
        $statement = $this->database->prepare(self::LOCALIZED_SELECT . ' WHERE w.id = :id');
        $statement->execute(['locale' => Locale::current(), 'id' => $id]);

        $wines = $this->mapRows($statement->fetchAll());

        return $wines[0] ?? null;
    }

    public function findRelated(Wine $wine, int $limit = 3): array
    {
        // najpierw wina z tej samej kategorii, potem pozostałe, w kolejności z katalogu
        $statement = $this->database->prepare(
            self::LOCALIZED_SELECT . '
             WHERE w.id <> :id
             ORDER BY (w.category = :category) DESC, w.id
             LIMIT :limit'
        );
        $statement->bindValue('locale', Locale::current());
        $statement->bindValue('id', $wine->id, PDO::PARAM_INT);
        $statement->bindValue('category', $wine->category);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRows($statement->fetchAll());
    }

    public function findDataById(int $id, string $locale = Locale::DEFAULT): ?WineData
    {
        // tłumaczenie nałożone na wersję podstawową; dla języka podstawowego tłumaczenia nie ma, więc wychodzą dane z wines
        $statement = $this->database->prepare(self::LOCALIZED_SELECT . ' WHERE w.id = :id');
        $statement->execute(['locale' => $locale, 'id' => $id]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return new WineData(
            name: (string) $row['name'],
            category: (string) $row['category'],
            type: (string) $row['type'],
            notes: (string) $row['notes'],
            price: (float) $row['price'],
            grape: $row['grape'],
            vintage: $row['vintage'] === null ? null : (int) $row['vintage'],
            abv: $row['abv'] === null ? null : (float) $row['abv'],
            award: $row['award'],
            story: $row['story'],
            aroma: $row['aroma'],
            palate: $row['palate'],
            finish: $row['finish'],
            serving: $row['serving'],
            cellaring: $row['cellaring'],
            pairings: $this->translatedPairings($row['pairings_json'] ?? null) ?? $this->loadPairings([$id])[$id] ?? [],
        );
    }

    /**
     * Dodaje wino razem z potrawami (INSERT ... RETURNING id, w jednej transakcji)
     * i zwraca encję z nadanym id. Wino dodane w innym języku niż podstawowy dostaje też tłumaczenie
     * z tymi samymi tekstami: późniejsza edycja wersji polskiej nie zmieni wtedy tego, co wpisano po angielsku.
     */
    public function create(WineData $data, string $locale = Locale::DEFAULT): Wine
    {
        try {
            $id = $this->inTransaction(function () use ($data, $locale): int {
                $statement = $this->database->prepare(
                    'INSERT INTO wines (name, category, type, grape, vintage, abv, award, notes, story,
                                        aroma, palate, finish, serving, cellaring, price)
                     VALUES (:name, :category, :type, :grape, :vintage, :abv, :award, :notes, :story,
                             :aroma, :palate, :finish, :serving, :cellaring, :price)
                     RETURNING id'
                );
                $statement->execute($this->toParameters($data));
                $id = (int) $statement->fetchColumn();

                $this->replacePairings($id, $data->pairings);

                if ($locale !== Locale::DEFAULT) {
                    $this->saveTranslation($id, $locale, $data);
                }

                return $id;
            });
        } catch (\Throwable $exception) {
            throw $this->translate($exception);
        }

        return $this->findById($id) ?? throw new \LogicException('Wino zniknęło tuż po zapisie.');
    }

    /**
     * Zmienia wino o podanym id; zwraca false, gdy takiego wina nie ma. W języku podstawowym zmienia wszystkie
     * pola w tabeli wines, a w innym języku tylko pola wspólne w wines, teksty i potrawy zapisuje w tłumaczeniu.
     */
    public function update(int $id, WineData $data, string $locale = Locale::DEFAULT): bool
    {
        if ($locale !== Locale::DEFAULT) {
            return $this->updateTranslated($id, $data, $locale);
        }

        try {
            return $this->inTransaction(function () use ($id, $data): bool {
                $statement = $this->database->prepare(
                    'UPDATE wines
                     SET name = :name, category = :category, type = :type, grape = :grape, vintage = :vintage,
                         abv = :abv, award = :award, notes = :notes, story = :story, aroma = :aroma,
                         palate = :palate, finish = :finish, serving = :serving, cellaring = :cellaring,
                         price = :price, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                );
                $statement->execute($this->toParameters($data) + ['id' => $id]);

                $found = $statement->rowCount() > 0;

                if ($found) {
                    $this->replacePairings($id, $data->pairings);
                }

                return $found;
            });
        } catch (\Throwable $exception) {
            throw $this->translate($exception);
        }
    }

    /** Edycja w języku innym niż podstawowy: pola wspólne w wines, teksty i potrawy w wine_translations. */
    private function updateTranslated(int $id, WineData $data, string $locale): bool
    {
        try {
            return $this->inTransaction(function () use ($id, $data, $locale): bool {
                $statement = $this->database->prepare(
                    'UPDATE wines
                     SET category = :category, vintage = :vintage, abv = :abv, price = :price,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                );
                $statement->execute([
                    'category' => $data->category,
                    'vintage' => $data->vintage,
                    'abv' => $data->abv,
                    'price' => $data->price,
                    'id' => $id,
                ]);

                if ($statement->rowCount() === 0) {
                    return false;
                }

                $this->saveTranslation($id, $locale, $data);

                return true;
            });
        } catch (\Throwable $exception) {
            throw $this->translate($exception);
        }
    }

    /**
     * Zapisuje (albo nadpisuje) tłumaczenie wina: teksty i listę potraw. Lista trafia do kolumny tablicowej
     * jako JSON zamieniony w bazie na tablicę, więc wartości nadal idą parametrem, bez sklejania SQL.
     */
    private function saveTranslation(int $id, string $locale, WineData $data): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO wine_translations (wine_id, locale, name, type, grape, award, notes, story, aroma,
                                            palate, finish, serving, cellaring, pairings)
             VALUES (:wine_id, :locale, :name, :type, :grape, :award, :notes, :story, :aroma,
                     :palate, :finish, :serving, :cellaring,
                     ARRAY(SELECT json_array_elements_text(CAST(:pairings AS json)))::varchar(150)[])
             ON CONFLICT (wine_id, locale) DO UPDATE SET
                 name = EXCLUDED.name, type = EXCLUDED.type, grape = EXCLUDED.grape, award = EXCLUDED.award,
                 notes = EXCLUDED.notes, story = EXCLUDED.story, aroma = EXCLUDED.aroma,
                 palate = EXCLUDED.palate, finish = EXCLUDED.finish, serving = EXCLUDED.serving,
                 cellaring = EXCLUDED.cellaring, pairings = EXCLUDED.pairings'
        );
        $statement->execute([
            'wine_id' => $id,
            'locale' => $locale,
            'name' => $data->name,
            'type' => $data->type,
            'grape' => $data->grape,
            'award' => $data->award,
            'notes' => $data->notes,
            'story' => $data->story,
            'aroma' => $data->aroma,
            'palate' => $data->palate,
            'finish' => $data->finish,
            'serving' => $data->serving,
            'cellaring' => $data->cellaring,
            'pairings' => json_encode(array_values($data->pairings), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function findImagePath(int $id): ?string
    {
        $statement = $this->database->prepare('SELECT image_path FROM wines WHERE id = :id');
        $statement->execute(['id' => $id]);
        $path = $statement->fetchColumn();

        return is_string($path) ? $path : null;
    }

    public function changeImage(int $id, ?string $path): bool
    {
        $statement = $this->database->prepare(
            'UPDATE wines SET image_path = :path, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->bindValue('path', $path);
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /** Usuwa wino (potrawy znikają razem z nim dzięki ON DELETE CASCADE); false, gdy nie istniało. */
    public function delete(int $id): bool
    {
        $statement = $this->database->prepare('DELETE FROM wines WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /** Naruszenie UNIQUE (nazwa + rocznik) staje się wyjątkiem domenowym; inne błędy przechodzą bez zmian. */
    private function translate(\Throwable $exception): \Throwable
    {
        if ($exception instanceof PDOException && $exception->getCode() === self::UNIQUE_VIOLATION) {
            return new DuplicateWineException('Wino o tej nazwie i roczniku już istnieje.', 0, $exception);
        }

        return $exception;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Wine>
     */
    private function mapRows(array $rows): array
    {
        $pairings = $this->loadPairings(array_map(static fn (array $row): int => (int) $row['id'], $rows));
        $wines = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $wines[] = Wine::fromArray($id, [
                'name' => $row['name'],
                'category' => $row['category'],
                'type' => $row['type'],
                'notes' => $row['notes'],
                'price' => Formatter::price((string) $row['price']),
                'grape' => $row['grape'],
                'vintage' => $row['vintage'],
                'abv' => $row['abv'] === null ? null : $this->formatAbv((string) $row['abv']),
                'award' => $row['award'],
                'story' => $row['story'],
                'aroma' => $row['aroma'],
                'palate' => $row['palate'],
                'finish' => $row['finish'],
                'serving' => $row['serving'],
                'cellaring' => $row['cellaring'],
                'pairings' => $this->translatedPairings($row['pairings_json'] ?? null) ?? $pairings[$id] ?? [],
                'image_path' => $row['image_path'],
            ]);
        }

        return $wines;
    }

    /**
     * Potrawy z tłumaczenia (kolumna JSON z to_json(pairings)); null, gdy tłumaczenia nie ma
     * albo nie ma w nim listy potraw, wtedy obowiązują potrawy z wine_pairings.
     *
     * @return list<string>|null
     */
    private function translatedPairings(mixed $json): ?array
    {
        if (!is_string($json) || $json === '') {
            return null;
        }

        $dishes = json_decode($json, true);

        if (!is_array($dishes) || $dishes === []) {
            return null;
        }

        return array_values(array_map('strval', $dishes));
    }

    /**
     * Potrawy dla wielu win jednym zapytaniem (bez zapytania na każde wino).
     *
     * @param list<int> $wineIds
     * @return array<int, list<string>>
     */
    private function loadPairings(array $wineIds): array
    {
        if ($wineIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($wineIds), '?'));
        $statement = $this->database->prepare(
            'SELECT wine_id, dish FROM wine_pairings WHERE wine_id IN (' . $placeholders . ')
             ORDER BY wine_id, sort_order'
        );
        $statement->execute($wineIds);

        $pairings = [];

        foreach ($statement->fetchAll() as $row) {
            $pairings[(int) $row['wine_id']][] = (string) $row['dish'];
        }

        return $pairings;
    }

    /**
     * Zastępuje potrawy wina podaną listą (kasuje stare, wstawia nowe w podanej kolejności).
     *
     * @param list<string> $pairings
     */
    private function replacePairings(int $wineId, array $pairings): void
    {
        $delete = $this->database->prepare('DELETE FROM wine_pairings WHERE wine_id = :wine_id');
        $delete->execute(['wine_id' => $wineId]);

        $insert = $this->database->prepare(
            'INSERT INTO wine_pairings (wine_id, sort_order, dish) VALUES (:wine_id, :sort_order, :dish)'
        );

        foreach (array_values($pairings) as $index => $dish) {
            $insert->execute(['wine_id' => $wineId, 'sort_order' => $index + 1, 'dish' => $dish]);
        }
    }

    /** @return array<string, string|int|float|null> */
    private function toParameters(WineData $data): array
    {
        return [
            'name' => $data->name,
            'category' => $data->category,
            'type' => $data->type,
            'grape' => $data->grape,
            'vintage' => $data->vintage,
            'abv' => $data->abv,
            'award' => $data->award,
            'notes' => $data->notes,
            'story' => $data->story,
            'aroma' => $data->aroma,
            'palate' => $data->palate,
            'finish' => $data->finish,
            'serving' => $data->serving,
            'cellaring' => $data->cellaring,
            'price' => $data->price,
        ];
    }

    /** "13.5" z bazy na "13,5%" (PL) albo "13.5%" (EN). */
    private function formatAbv(string $value): string
    {
        return Formatter::number((float) $value, 1) . '%';
    }
}
