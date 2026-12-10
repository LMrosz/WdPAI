<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Waluta wyświetlania cen (wiersz tabeli currencies). Ceny w bazie są w złotych, a kurs mówi,
 * ile jednostek tej waluty przypada na 1 zł (PLN ma zawsze 1).
 */
final readonly class Currency
{
    public const BASE_CODE = 'PLN';

    /** @param string $ratePerPln kurs jako tekst z NUMERIC (np. "0.235294"), żeby nie tracić dokładności */
    public function __construct(
        public string $code,
        public string $symbol,
        public string $ratePerPln,
    ) {
    }

    /** Złoty: waluta bazowa i domyślna, która nie wymaga odczytu z bazy. */
    public static function base(): self
    {
        return new self(self::BASE_CODE, 'zł', '1');
    }

    public function isBase(): bool
    {
        return $this->code === self::BASE_CODE;
    }

    /** Kwota w PLN ("165.00") przeliczona na tę walutę i zaokrąglona do dwóch miejsc, jako tekst ("38.82"). */
    public function fromPln(string $amount): string
    {
        return number_format(round((float) $amount * (float) $this->ratePerPln, 2), 2, '.', '');
    }

    /** Ile złotych kosztuje jednostka tej waluty (odwrotność kursu), np. 4.2500 dla EUR. */
    public function plnPerUnit(): float
    {
        return round(1 / (float) $this->ratePerPln, 4);
    }
}
