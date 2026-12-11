<?php

declare(strict_types=1);

namespace App\Service;

use App\Database;
use App\Model\Currency;
use App\Repository\CurrencyRepositoryInterface;
use App\Repository\PostgresCurrencyRepository;

/**
 * Waluta cen bieżącego żądania. Wybór zapamiętuje ciasteczko "currency" (kod ISO), tak jak język w klasie
 * Locale. Bez ciasteczka (albo z kodem, którego nie ma w bazie) obowiązuje złoty, a do bazy nie trzeba
 * wtedy zaglądać. Awaria bazy nie psuje strony: ceny zostają w złotych, a przełącznik waluty się nie pokazuje.
 */
final class CurrencyContext
{
    public const COOKIE = 'currency';

    private const MAX_AGE = 31536000;

    private static ?CurrencyRepositoryInterface $repository = null;

    /** @var list<Currency>|null waluty odczytane raz na żądanie */
    private static ?array $available = null;

    private static ?Currency $current = null;

    /** Waluta bieżącego żądania: zapamiętana w ciasteczku albo złoty. */
    public static function current(): Currency
    {
        if (self::$current !== null) {
            return self::$current;
        }

        $cookie = $_COOKIE[self::COOKIE] ?? null;

        if (!is_string($cookie) || $cookie === Currency::BASE_CODE) {
            return self::$current = Currency::base();
        }

        foreach (self::available() as $currency) {
            if ($currency->code === $cookie) {
                return self::$current = $currency;
            }
        }

        return self::$current = Currency::base();
    }

    /**
     * Waluty do wyboru (PLN pierwszy). Przy awarii bazy tylko złoty.
     *
     * @return list<Currency>
     */
    public static function available(): array
    {
        if (self::$available !== null) {
            return self::$available;
        }

        try {
            $currencies = self::repository()->findAll();
        } catch (\Throwable) {
            $currencies = [];
        }

        return self::$available = $currencies !== [] ? $currencies : [Currency::base()];
    }

    /** Waluta o podanym kodzie z listy dostępnych (kod bez względu na wielkość liter) albo null. */
    public static function find(string $code): ?Currency
    {
        foreach (self::available() as $currency) {
            if ($currency->code === strtoupper($code)) {
                return $currency;
            }
        }

        return null;
    }

    /** Zapamiętuje wybór w ciasteczku i od razu stosuje go w bieżącym żądaniu. */
    public static function remember(Currency $currency): void
    {
        self::$current = $currency;

        setcookie(self::COOKIE, $currency->code, [
            'expires' => time() + self::MAX_AGE,
            'path' => '/',
            'secure' => Session::isHttps() || Session::httpsRequired(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Podstawia repozytorium (testy) i czyści zapamiętane wartości; null wraca do bazy PostgreSQL. */
    public static function reset(?CurrencyRepositoryInterface $repository = null): void
    {
        self::$repository = $repository;
        self::$available = null;
        self::$current = null;
    }

    private static function repository(): CurrencyRepositoryInterface
    {
        return self::$repository ??= new PostgresCurrencyRepository(Database::shared());
    }
}
