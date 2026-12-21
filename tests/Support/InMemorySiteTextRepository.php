<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Repository\SiteTextRepositoryInterface;

/** Zmienione teksty w pamięci zamiast w PostgreSQL: testy nie zależą od bazy ani od siebie nawzajem. */
final class InMemorySiteTextRepository implements SiteTextRepositoryInterface
{
    /** @param array<string, array<string, mixed>> $texts język => klucz => wartość */
    public function __construct(private array $texts = [])
    {
    }

    public function findAll(): array
    {
        return $this->texts;
    }

    public function replaceLocale(string $locale, array $texts, ?int $userId): void
    {
        $this->texts[$locale] = $texts;

        if ($texts === []) {
            unset($this->texts[$locale]);
        }
    }

    public function lastChange(string $locale): ?array
    {
        return isset($this->texts[$locale]) ? ['at' => new \DateTimeImmutable('2026-01-01'), 'by' => null] : null;
    }
}
