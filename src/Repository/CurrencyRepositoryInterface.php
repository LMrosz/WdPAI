<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Currency;

/** Waluty, w których można pokazać ceny; kontrolery i serwisy zależą tylko od tego interfejsu. */
interface CurrencyRepositoryInterface
{
    /**
     * Wszystkie waluty w kolejności wyświetlania (PLN pierwszy).
     *
     * @return list<Currency>
     */
    public function findAll(): array;

    /** Waluta o podanym kodzie ISO (wielkie litery) albo null, gdy jej nie ma w słowniku. */
    public function findByCode(string $code): ?Currency;
}
