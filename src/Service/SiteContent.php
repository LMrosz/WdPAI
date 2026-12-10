<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Dostęp do tekstów i danych marki winnicy po kluczach z kropką (np. "home.title").
 * Źródłem jest tablica: katalog polski (config/content.php, język domyślny) z nałożonym katalogiem
 * wybranego języka (config/content.<kod>.php). Klucz, którego brakuje w tłumaczeniu, zachowuje
 * polski tekst, więc luka w tłumaczeniu nie wyświetla gołego klucza.
 */
final class SiteContent
{
    /** @param array<string, mixed> $data */
    public function __construct(private array $data)
    {
    }

    /** @var array<string, self> */
    private static array $cache = [];

    /** Katalog w języku bieżącego żądania (Locale::current()), wczytywany raz na język. */
    public static function current(): self
    {
        $locale = Locale::current();

        return self::$cache[$locale] ??= self::forLocale(dirname(__DIR__, 2) . '/config', $locale);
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
     */
    public static function forLocale(string $configDir, string $locale): self
    {
        $base = self::fromFile($configDir . '/content.php');

        if ($locale === Locale::DEFAULT || !Locale::isSupported($locale)) {
            return $base;
        }

        $overlay = self::fromFile($configDir . '/content.' . $locale . '.php');

        return new self(self::merge($base->data, $overlay->data));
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
