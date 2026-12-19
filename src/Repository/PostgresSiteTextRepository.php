<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/** Teksty serwisu w PostgreSQL. Cały SQL tabeli site_texts jest tutaj, zawsze z parametrami. */
final class PostgresSiteTextRepository implements SiteTextRepositoryInterface
{
    use RunsInTransaction;

    public function __construct(private readonly PDO $database)
    {
    }

    public function findAll(): array
    {
        $statement = $this->database->query('SELECT locale, text_key, value::text AS value FROM site_texts ORDER BY locale, text_key');
        $texts = [];

        foreach ($statement->fetchAll() as $row) {
            $texts[(string) $row['locale']][(string) $row['text_key']] = json_decode((string) $row['value'], true, 16, JSON_THROW_ON_ERROR);
        }

        return $texts;
    }

    public function replaceLocale(string $locale, array $texts, ?int $userId): void
    {
        $this->inTransaction(function () use ($locale, $texts, $userId): void {
            $delete = $this->database->prepare('DELETE FROM site_texts WHERE locale = :locale');
            $delete->execute(['locale' => $locale]);

            $insert = $this->database->prepare(
                'INSERT INTO site_texts (text_key, locale, value, updated_by)
                 VALUES (:text_key, :locale, CAST(:value AS jsonb), :updated_by)'
            );

            foreach ($texts as $key => $value) {
                $insert->bindValue('text_key', $key);
                $insert->bindValue('locale', $locale);
                $insert->bindValue('value', json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                $insert->bindValue('updated_by', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $insert->execute();
            }
        });
    }

    public function lastChange(string $locale): ?array
    {
        // LEFT JOIN: konto autora mogło zostać usunięte (updated_by = NULL), a zmiana nadal obowiązuje
        $statement = $this->database->prepare(
            'SELECT t.updated_at, u.email
             FROM site_texts t
             LEFT JOIN users u ON u.id = t.updated_by
             WHERE t.locale = :locale
             ORDER BY t.updated_at DESC
             LIMIT 1'
        );
        $statement->execute(['locale' => $locale]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'at' => new \DateTimeImmutable((string) $row['updated_at']),
            'by' => $row['email'] === null ? null : (string) $row['email'],
        ];
    }
}
