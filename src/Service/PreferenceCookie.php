<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Ciasteczka z ustawieniami wyglądu i treści (język, waluta). Nie zawierają danych osobowych,
 * więc żyją rok i przeżywają wylogowanie. Jedno miejsce ustala ich atrybuty bezpieczeństwa:
 * HttpOnly (skrypty ich nie czytają), SameSite=Lax i Secure, gdy połączenie jest szyfrowane.
 */
final class PreferenceCookie
{
    public const MAX_AGE = 31536000;

    /** Wartość ciasteczka albo null, gdy go nie ma lub nie jest tekstem. */
    public static function read(string $name): ?string
    {
        $value = $_COOKIE[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    public static function write(string $name, string $value): void
    {
        setcookie($name, $value, [
            'expires' => time() + self::MAX_AGE,
            'path' => '/',
            'secure' => Session::isHttps() || Session::httpsRequired(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
