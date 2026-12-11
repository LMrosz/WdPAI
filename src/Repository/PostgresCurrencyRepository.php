<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Currency;
use PDO;

/** Słownik walut z PostgreSQL (tabela currencies, patrz database/10-currencies.sql). */
final class PostgresCurrencyRepository implements CurrencyRepositoryInterface
{
    private const COLUMNS = 'code, symbol, rate_per_pln';

    public function __construct(private readonly PDO $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->query(
            'SELECT ' . self::COLUMNS . ' FROM currencies ORDER BY sort_order, code'
        )->fetchAll();

        return array_map($this->mapRow(...), $rows);
    }

    public function findByCode(string $code): ?Currency
    {
        $statement = $this->database->prepare('SELECT ' . self::COLUMNS . ' FROM currencies WHERE code = :code');
        $statement->execute(['code' => $code]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    /** @param array<string, mixed> $row */
    private function mapRow(array $row): Currency
    {
        return new Currency(
            code: (string) $row['code'],
            symbol: (string) $row['symbol'],
            ratePerPln: (string) $row['rate_per_pln'],
        );
    }
}
