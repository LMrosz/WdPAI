<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Liczby, ceny, czas trwania i daty zapisane według języka interfejsu. Wzorce i nazwy miesięcy
 * pochodzą z katalogu tekstów (sekcja "format"), więc dodanie języka nie wymaga zmian w kodzie.
 * Bez podanego katalogu używany jest katalog języka bieżącego żądania.
 */
final class Formatter
{
    private const TIMEZONE = 'Europe/Warsaw';

    /** Liczba z separatorem dziesiętnym języka, np. 13.5 daje "13,5" (PL) albo "13.5" (EN). */
    public static function number(float $value, int $decimals, ?SiteContent $content = null): string
    {
        $content ??= SiteContent::current();

        return number_format($value, $decimals, self::decimalSeparator($content), '');
    }

    /** Liczba do pola formularza: bez zbędnych zer, np. 165.0 daje "165", 72.5 daje "72,5" (PL). */
    public static function numberForInput(float $value, ?SiteContent $content = null): string
    {
        $separator = self::decimalSeparator($content ?? SiteContent::current());

        return rtrim(rtrim(number_format($value, 2, $separator, ''), '0'), $separator);
    }

    /** Kwota z bazy (NUMERIC): "165.00" daje "165 zł" (PL) albo "PLN 165" (EN); grosze tylko, gdy są. */
    public static function price(string $amount, ?SiteContent $content = null): string
    {
        $content ??= SiteContent::current();
        $value = (float) $amount;
        $decimals = floor($value) === $value ? 0 : 2;
        $thousands = $content->get('format.thousands_separator');

        $number = number_format(
            $value,
            $decimals,
            self::decimalSeparator($content),
            is_string($thousands) ? $thousands : ' ',
        );

        return $content->text('format.price', ['amount' => $number]);
    }

    /** Czas trwania: "45 min", "1,5 godziny", "2 godziny", "5 godzin" (PL) albo "1.5 hours", "2 hours" (EN). */
    public static function duration(int $minutes, ?SiteContent $content = null): string
    {
        $content ??= SiteContent::current();

        if ($minutes < 60) {
            return $content->text('format.minutes', ['count' => $minutes]);
        }

        if ($minutes % 60 !== 0) {
            return $content->text('format.hours_fraction', ['count' => self::number($minutes / 60, 1, $content)]);
        }

        $whole = intdiv($minutes, 60);
        $lastDigit = $whole % 10;
        $lastTwoDigits = $whole % 100;

        // formy liczby mnogiej: "one" (1), "few" (2-4 poza 12-14) i "many" (reszta); angielski podaje dwie takie same
        $form = match (true) {
            $whole === 1 => 'hours_one',
            $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14) => 'hours_few',
            default => 'hours_many',
        };

        return $content->text('format.' . $form, ['count' => $whole]);
    }

    /** Data i godzina w czasie lokalnym winnicy, np. "5 grudnia 2026, 14:00" (PL) albo "December 5, 2026, 14:00" (EN). */
    public static function dateTime(\DateTimeImmutable $moment, ?SiteContent $content = null): string
    {
        $content ??= SiteContent::current();
        $local = $moment->setTimezone(new \DateTimeZone(self::TIMEZONE));
        $month = $content->get('format.months');
        $monthName = is_array($month) ? ($month[(int) $local->format('n')] ?? '') : '';

        return $content->text('format.date_time', [
            'day' => (int) $local->format('j'),
            'month' => (string) $monthName,
            'year' => (int) $local->format('Y'),
            'time' => $local->format('H:i'),
        ]);
    }

    private static function decimalSeparator(SiteContent $content): string
    {
        $separator = $content->get('format.decimal_separator');

        return is_string($separator) && $separator !== '' ? $separator : '.';
    }
}
