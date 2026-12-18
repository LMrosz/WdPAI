<?php

declare(strict_types=1);

namespace Tests\Service;

use PHPUnit\Framework\TestCase;

/**
 * Katalog angielski ma dokładnie te same klucze co polski i te same znaczniki {…}, więc przełączenie
 * języka nigdzie nie pokaże polskiego tekstu ani gołego klucza.
 */
final class TranslationsTest extends TestCase
{
    /** Klucze, które celowo istnieją tylko w katalogu polskim (angielski dziedziczy je bez zmian). */
    private const PL_ONLY = ['site.name', 'site.platform', 'lang.pl', 'lang.en'];

    /** @return array<string, mixed> */
    private function load(string $file): array
    {
        $data = require dirname(__DIR__, 2) . '/config/' . $file;
        $this->assertIsArray($data);

        return $data;
    }

    /**
     * @param array<array-key, mixed> $data
     * @return array<string, string> ścieżka z kropkami => tekst (listy mają klucze z indeksem)
     */
    private function flatten(array $data, string $prefix = ''): array
    {
        $flat = [];

        foreach ($data as $key => $value) {
            $path = $prefix . $key;

            if (is_array($value)) {
                $flat += $this->flatten($value, $path . '.');
            } else {
                $flat[$path] = (string) $value;
            }
        }

        return $flat;
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/\{([a-z0-9_.]+)\}/i', $text, $matches);
        sort($matches[1]);

        return $matches[1];
    }

    public function testEveryPolishKeyHasEnglishTranslation(): void
    {
        $pl = $this->flatten($this->load('content.php'));
        $en = $this->flatten($this->load('content.en.php'));

        $missing = array_diff(array_keys($pl), array_keys($en), self::PL_ONLY);

        $this->assertSame([], array_values($missing), 'Brak tłumaczenia EN: ' . implode(', ', $missing));
    }

    public function testEnglishCatalogHasNoUnknownKeys(): void
    {
        $pl = $this->flatten($this->load('content.php'));
        $en = $this->flatten($this->load('content.en.php'));

        $extra = array_diff(array_keys($en), array_keys($pl));

        $this->assertSame([], array_values($extra), 'Klucze EN bez polskiego odpowiednika: ' . implode(', ', $extra));
    }

    public function testTranslationsKeepTheSamePlaceholders(): void
    {
        $pl = $this->flatten($this->load('content.php'));
        $en = $this->flatten($this->load('content.en.php'));

        foreach ($en as $key => $text) {
            if (str_starts_with($key, 'format.money.')) {
                // układ kwoty może używać {symbol} albo {code}; wspólna jest tylko liczba ({amount}), sprawdzana osobno
                continue;
            }

            $this->assertSame($this->placeholders($pl[$key] ?? ''), $this->placeholders($text), $key);
        }
    }

    public function testEnglishTextsAreNotLeftAsPolishCopies(): void
    {
        $pl = $this->flatten($this->load('content.php'));
        $en = $this->flatten($this->load('content.en.php'));
        // te same napisy w obu językach bywają poprawne: znaczniki, liczby, kody błędów, nazwy własne
        // i słowa brzmiące tak samo po polsku i angielsku (Menu)
        $properNames = '/^(Corvo Bianco|VinoKeep|Administrator|Menu|Sepremento.*|Geralt.*)$/u';

        foreach ($en as $key => $text) {
            $withoutPlaceholders = (string) preg_replace('/\{[a-z0-9_.]+\}/i', '', $text);
            $hasWords = preg_match('/\p{L}{4,}/u', $withoutPlaceholders) === 1;

            if (($pl[$key] ?? null) === $text && $hasWords && preg_match($properNames, $text) !== 1) {
                $this->fail('Tekst EN jest kopią polskiego: ' . $key . ' = ' . $text);
            }
        }

        $this->addToAssertionCount(1);
    }

    public function testValidationMessagesExistForEveryValidatorRule(): void
    {
        $rules = ['required', 'email', 'min_length', 'max_length', 'matches', 'letter_and_digit', 'special_character',
            'in_list', 'integer_between', 'decimal_between', 'max_bytes'];

        foreach (['content.php', 'content.en.php'] as $file) {
            $flat = $this->flatten($this->load($file));

            foreach ($rules as $rule) {
                $this->assertArrayHasKey('validation.' . $rule, $flat, $file . ': ' . $rule);
            }
        }
    }

    public function testFormatSectionIsCompleteInBothLanguages(): void
    {
        foreach (['content.php', 'content.en.php'] as $file) {
            $format = $this->load($file)['format'];

            $this->assertCount(12, $format['months'], $file);
            $this->assertNotSame('', $format['decimal_separator'], $file);
            $this->assertArrayHasKey('default', $format['money'], $file);
            $this->assertArrayHasKey('PLN', $format['money'], $file);

            foreach ($format['money'] as $code => $pattern) {
                $this->assertStringContainsString('{amount}', $pattern, $file . ': ' . $code);
            }
        }
    }
}
