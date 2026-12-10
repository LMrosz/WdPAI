<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Język interfejsu bieżącego żądania. Wybór zapamiętuje ciasteczko "lang" (pl albo en), a gdy go nie ma
 * lub ma nieznaną wartość, obowiązuje język domyślny (polski). Ciasteczko nie zawiera danych osobowych,
 * więc przeżywa wylogowanie i zamknięcie przeglądarki (rok).
 */
final class Locale
{
    public const DEFAULT = 'pl';

    public const COOKIE = 'lang';

    /** @var list<string> */
    public const SUPPORTED = ['pl', 'en'];

    private const MAX_AGE = 31536000;

    private static ?string $current = null;

    public static function isSupported(string $code): bool
    {
        return in_array($code, self::SUPPORTED, true);
    }

    /** Kod języka bieżącego żądania: zapamiętany w ciasteczku albo domyślny. */
    public static function current(): string
    {
        if (self::$current !== null) {
            return self::$current;
        }

        $cookie = $_COOKIE[self::COOKIE] ?? null;

        return self::$current = is_string($cookie) && self::isSupported($cookie) ? $cookie : self::DEFAULT;
    }

    /** Ustawia język do końca żądania (bez ciasteczka) — np. dla wiadomości e-mail wysyłanych z zadania CRON. */
    public static function use(string $code): void
    {
        self::$current = self::isSupported($code) ? $code : self::DEFAULT;
    }

    /** Zapamiętuje wybór użytkownika w ciasteczku i od razu stosuje go w bieżącym żądaniu. */
    public static function remember(string $code): void
    {
        if (!self::isSupported($code)) {
            throw new \InvalidArgumentException('Unsupported language: ' . $code);
        }

        self::$current = $code;

        setcookie(self::COOKIE, $code, [
            'expires' => time() + self::MAX_AGE,
            'path' => '/',
            'secure' => Session::isHttps() || Session::httpsRequired(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Wraca do ustawienia z ciasteczka (testy i procesy długotrwałe). */
    public static function reset(): void
    {
        self::$current = null;
    }

    /**
     * Ścieżka, do której wracamy po zmianie języka. Tylko adres lokalny (jeden "/" na początku,
     * bez "\", znaków sterujących i adresu zewnętrznego), inaczej strona główna — to chroni przed
     * otwartym przekierowaniem.
     */
    public static function safeReturnPath(mixed $path): string
    {
        if (!is_string($path) || $path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return '/';
        }

        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) {
            return '/';
        }

        return $path;
    }
}
