<?php

declare(strict_types=1);

namespace App\Repository;

/** Teksty serwisu zmienione w panelu administratora (tabela site_texts); domyślne są w config/content*.php. */
interface SiteTextRepositoryInterface
{
    /**
     * Wszystkie zmienione teksty, pogrupowane według języka.
     *
     * @return array<string, array<string, mixed>> kod języka => klucz tekstu (np. "home.title") => wartość
     */
    public function findAll(): array;

    /**
     * Zastępuje zmienione teksty jednego języka podanym zestawem (w jednej transakcji). Pusty zestaw
     * przywraca w tym języku teksty domyślne.
     *
     * @param array<string, mixed> $texts klucz tekstu => wartość (tekst albo lista)
     */
    public function replaceLocale(string $locale, array $texts, ?int $userId): void;

    /**
     * Ostatnia zmiana tekstów w danym języku: kiedy i kto (adres e-mail), albo null, gdy teksty są domyślne.
     *
     * @return array{at: \DateTimeImmutable, by: string|null}|null
     */
    public function lastChange(string $locale): ?array;
}
