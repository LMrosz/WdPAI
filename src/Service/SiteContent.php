<?php

declare(strict_types=1);

namespace App\Service;

use App\Database;
use App\Repository\PostgresSiteTextRepository;
use App\Repository\SiteTextRepositoryInterface;

/**
 * Dostęp do tekstów i danych marki winnicy po kluczach z kropką (np. "home.title").
 * Źródłem jest tablica: katalog polski (config/content.php, język domyślny) z nałożonym katalogiem
 * wybranego języka (config/content.<kod>.php). Klucz, którego brakuje w tłumaczeniu, zachowuje
 * polski tekst, więc luka w tłumaczeniu nie wyświetla gołego klucza.
 *
 * Na teksty z plików nakładane są zmiany zapisane przez administratora w panelu (tabela site_texts,
 * tylko klucze z ContentEditor::FIELDS). Awaria bazy nie psuje strony: zostają teksty z plików.
 */
final class SiteContent
{
    /** @param array<string, mixed> $data */
    public function __construct(private array $data)
    {
    }

    /** @var array<string, self> */
    private static array $cache = [];

    private static ?SiteTextRepositoryInterface $texts = null;

    /** @var array<string, array<string, mixed>>|null zmiany z panelu, odczytane raz na żądanie */
    private static ?array $overrides = null;

    /** Katalog w języku bieżącego żądania (Locale::current()), wczytywany raz na język. */
    public static function current(): self
    {
        return self::localized(Locale::current());
    }

    /**
     * Katalog w podanym języku razem ze zmianami z panelu (np. przypomnienie z CRON w języku konta gościa).
     * Nieobsługiwany kod daje język domyślny.
     */
    public static function localized(string $locale): self
    {
        return self::$cache[$locale] ??= self::forLocale(self::configDir(), $locale, self::overrides());
    }

    /**
     * Teksty, do których formularz w panelu porównuje wpisane wartości: pliki i zmiany w innych językach,
     * ale bez zmian zapisanych w tym języku (inaczej niezmienione pole zostałoby zapisane jako zmiana).
     */
    public static function defaults(string $locale): self
    {
        $overrides = self::overrides();
        unset($overrides[$locale]);

        return self::forLocale(self::configDir(), $locale, $overrides);
    }

    /** Podstawia źródło zmian (testy) i czyści zapamiętane katalogi; null wraca do bazy PostgreSQL. */
    public static function useTexts(?SiteTextRepositoryInterface $texts): void
    {
        self::$texts = $texts;
        self::$overrides = null;
        self::$cache = [];
    }

    /** @return array<string, array<string, mixed>> */
    private static function overrides(): array
    {
        if (self::$overrides !== null) {
            return self::$overrides;
        }

        try {
            return self::$overrides = (self::$texts ??= new PostgresSiteTextRepository(Database::shared()))->findAll();
        } catch (\Throwable) {
            // bez bazy serwis działa na tekstach z plików
            return self::$overrides = [];
        }
    }

    private static function configDir(): string
    {
        return dirname(__DIR__, 2) . '/config';
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new \RuntimeException('Content file not found: ' . $path);
        }

        $data = require $path;

        if (!is_array($data)) {
            throw new \RuntimeException('Content file must return an array: ' . $path);
        }

        return new self($data);
    }

    /**
     * Katalog dla języka: polski plik bazowy, a dla innego języka nałożone na niego tłumaczenie.
     * Kod języka musi być jednym z obsługiwanych (Locale::SUPPORTED); nic z żądania nie trafia do ścieżki pliku.
     *
     * Zmiany z panelu ($overrides: język => klucz => wartość) nakładane są warstwami: plik polski, zmiany polskie,
     * plik języka, zmiany tego języka. Dzięki temu zmiana tekstu, którego tłumaczenie nie ma (np. nazwy winnicy),
     * działa w obu językach, a przetłumaczony tekst ma pierwszeństwo przed polską zmianą.
     *
     * @param array<string, array<string, mixed>> $overrides
     */
    public static function forLocale(string $configDir, string $locale, array $overrides = []): self
    {
        $data = self::merge(self::fromFile($configDir . '/content.php')->data, self::expand($overrides[Locale::DEFAULT] ?? []));

        if ($locale === Locale::DEFAULT || !Locale::isSupported($locale)) {
            return new self($data);
        }

        $data = self::merge($data, self::fromFile($configDir . '/content.' . $locale . '.php')->data);

        return new self(self::merge($data, self::expand($overrides[$locale] ?? [])));
    }

    /**
     * Płaskie klucze z kropką ("home.title" => tekst) jako zagnieżdżona tablica, gotowa do merge(). Pomija klucze
     * spoza białej listy ContentEditor::FIELDS, więc wiersz dopisany do bazy z pominięciem panelu nic nie zmieni.
     *
     * @param array<string, mixed> $flat
     * @return array<string, mixed>
     */
    private static function expand(array $flat): array
    {
        $nested = [];

        foreach ($flat as $key => $value) {
            if (!ContentEditor::isEditable($key)) {
                continue;
            }

            [$section, $name] = explode('.', $key, 2);
            $nested[$section][$name] = $value;
        }

        return $nested;
    }

    /**
     * Nakłada tłumaczenie na katalog bazowy: tablice z nazwanymi kluczami łączy rekurencyjnie,
     * a listy (np. "home.stats", "about.features") podmienia w całości, bo po scaleniu po indeksach
     * zostałyby elementy z drugiego języka.
     *
     * @param array<array-key, mixed> $base
     * @param array<array-key, mixed> $overlay
     * @return array<array-key, mixed>
     */
    public static function merge(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if (
                is_array($value)
                && isset($base[$key])
                && is_array($base[$key])
                && !array_is_list($value)
                && !array_is_list($base[$key])
            ) {
                $base[$key] = self::merge($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /** Surowa wartość (tekst lub lista, np. "home.stats"); null, gdy klucza nie ma. */
    public function get(string $key): mixed
    {
        $value = $this->data;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Tekst z podstawionymi znacznikami {klucz} (z treści) oraz {nazwa} z $replace.
     * Brakujący klucz zwraca sam klucz, dzięki czemu luka w treści jest widoczna na stronie.
     *
     * @param array<string, scalar> $replace
     */
    public function text(string $key, array $replace = []): string
    {
        $value = $this->get($key);

        return is_string($value) ? $this->fill($value, $replace) : $key;
    }

    /**
     * Podstawia znaczniki {klucz} w dowolnym tekście (np. w opisie pozycji z listy).
     *
     * @param array<string, scalar> $replace
     */
    public function fill(string $template, array $replace = []): string
    {
        return (string) preg_replace_callback(
            '/\{([a-z0-9_.]+)\}/i',
            function (array $match) use ($replace): string {
                $name = $match[1];

                if (array_key_exists($name, $replace)) {
                    return (string) $replace[$name];
                }

                $found = $this->get($name);

                return is_string($found) ? $found : $match[0];
            },
            $template,
        );
    }
}
