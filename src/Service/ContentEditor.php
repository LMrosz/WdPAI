<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Reguły edycji tekstów serwisu w panelu administratora (/admin/content).
 *
 * FIELDS to biała lista: tylko te klucze z config/content*.php można zmienić z panelu, a SiteContent nakłada
 * z bazy wyłącznie je. Pola mają cztery typy:
 *   - text i textarea: jeden tekst (jedno- albo wielowierszowe pole),
 *   - lines: lista tekstów, w formularzu po jednej pozycji w wierszu (np. akapity historii),
 *   - pairs: lista par etykieta–wartość, w formularzu "etykieta | wartość" w każdym wierszu (np. statystyki).
 *
 * Serwis nie zna HTTP ani bazy: zamienia teksty na wartości pól formularza i z powrotem, sprawdza je
 * i wybiera te, które różnią się od tekstów domyślnych (tylko one trafiają do bazy).
 */
final class ContentEditor
{
    /** Separator etykiety i wartości w polach typu pairs. */
    public const PAIR_SEPARATOR = '|';

    /**
     * Klucz tekstu => definicja pola: sekcja formularza, typ, limit znaków (dla list: jednej pozycji)
     * i, dla list, największa liczba pozycji.
     *
     * @var array<string, array{section: string, type: string, max: int, items?: int}>
     */
    public const FIELDS = [
        'site.name' => ['section' => 'brand', 'type' => 'text', 'max' => 60],
        'site.tagline' => ['section' => 'brand', 'type' => 'text', 'max' => 100],
        'home.eyebrow' => ['section' => 'home', 'type' => 'text', 'max' => 80],
        'home.title' => ['section' => 'home', 'type' => 'text', 'max' => 150],
        'home.intro' => ['section' => 'home', 'type' => 'textarea', 'max' => 600],
        'home.cta' => ['section' => 'home', 'type' => 'text', 'max' => 80],
        'home.stats' => ['section' => 'home', 'type' => 'pairs', 'max' => 60, 'items' => 6],
        'about.eyebrow' => ['section' => 'about', 'type' => 'text', 'max' => 80],
        'about.title' => ['section' => 'about', 'type' => 'text', 'max' => 150],
        'about.intro' => ['section' => 'about', 'type' => 'textarea', 'max' => 600],
        'about.history' => ['section' => 'about', 'type' => 'lines', 'max' => 800, 'items' => 6],
        'about.facts' => ['section' => 'about', 'type' => 'pairs', 'max' => 100, 'items' => 8],
        'about.estate_intro' => ['section' => 'about', 'type' => 'textarea', 'max' => 300],
        'about.features' => ['section' => 'about', 'type' => 'lines', 'max' => 150, 'items' => 10],
        'footer.rights' => ['section' => 'footer', 'type' => 'text', 'max' => 150],
        'footer.powered' => ['section' => 'footer', 'type' => 'text', 'max' => 100],
    ];

    public static function isEditable(string $key): bool
    {
        return isset(self::FIELDS[$key]);
    }

    /** Nazwa pola formularza dla klucza ("home.title" => "home_title"); PHP zamienia kropki w nazwach pól POST na "_". */
    public static function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    /**
     * Reguły walidatora dla pola (te same trafiają do atrybutu data-rules w przeglądarce). Dla list limit
     * dotyczy całego pola; liczbę pozycji, długość pojedynczej pozycji i format par sprawdza parse().
     *
     * @return list<string>
     */
    public static function rules(string $key): array
    {
        $field = self::FIELDS[$key];
        $max = isset($field['items']) ? $field['items'] * ($field['max'] + 3) : $field['max'];

        return ['required', 'max_length:' . $max];
    }

    /**
     * Wartości pól formularza z bieżących tekstów: listy po jednej pozycji w wierszu, pary jako "etykieta | wartość".
     *
     * @return array<string, string> klucz tekstu => wartość pola
     */
    public function formValues(SiteContent $content): array
    {
        $values = [];

        foreach (array_keys(self::FIELDS) as $key) {
            $values[$key] = $this->toInput($key, $content->get($key));
        }

        return $values;
    }

    /**
     * Sprawdza i zamienia wpisane wartości na teksty do zapisu.
     *
     * @param array<string, string> $input klucz tekstu => wpisana wartość pola
     * @return array{0: array<string, mixed>, 1: array<string, array{key: string, params: array<string, scalar>}>}
     *         teksty (klucz => tekst albo lista) i błędy (klucz => klucz komunikatu z treści i jego parametry)
     */
    public function parse(array $input): array
    {
        $rules = [];

        foreach (array_keys(self::FIELDS) as $key) {
            $input[$key] = $this->normalizeNewlines(trim($input[$key] ?? ''));
            $rules[$key] = self::rules($key);
        }

        $errors = [];

        foreach (Validator::withRules($input, $rules)->errors() as $key => $error) {
            $errors[$key] = ['key' => 'validation.' . $error['rule'], 'params' => $error['params']];
        }

        $values = [];

        foreach (self::FIELDS as $key => $field) {
            if (isset($errors[$key])) {
                continue;
            }

            [$value, $error] = match ($field['type']) {
                'lines' => $this->parseLines($input[$key], $field),
                'pairs' => $this->parsePairs($input[$key], $field),
                default => [$input[$key], null],
            };

            if ($error !== null) {
                $errors[$key] = $error;

                continue;
            }

            $values[$key] = $value;
        }

        return [$values, $errors];
    }

    /**
     * Teksty, które różnią się od domyślnych (z plików i ewentualnych zmian w innych językach). Tylko one
     * trafiają do bazy, więc tekst, którego administrator nie ruszył, dalej zmienia się razem z plikami.
     *
     * @param array<string, mixed> $values wynik parse()
     * @return array<string, mixed>
     */
    public function changes(array $values, SiteContent $defaults): array
    {
        $changes = [];

        foreach ($values as $key => $value) {
            if ($this->toInput($key, $value) !== $this->toInput($key, $defaults->get($key))) {
                $changes[$key] = $value;
            }
        }

        return $changes;
    }

    /** Tekst albo lista zapisana jako wartość pola formularza (ta sama postać służy do porównania z domyślnymi). */
    private function toInput(string $key, mixed $value): string
    {
        return match (self::FIELDS[$key]['type']) {
            'lines' => implode("\n", array_map('strval', is_array($value) ? $value : [])),
            'pairs' => implode("\n", array_map(
                static fn (mixed $pair): string => is_array($pair)
                    ? ($pair['label'] ?? '') . ' ' . self::PAIR_SEPARATOR . ' ' . ($pair['value'] ?? '')
                    : '',
                is_array($value) ? $value : [],
            )),
            default => is_string($value) ? $value : '',
        };
    }

    /**
     * @param array{max: int, items?: int} $field
     * @return array{0: list<string>, 1: array{key: string, params: array<string, scalar>}|null}
     */
    private function parseLines(string $text, array $field): array
    {
        $items = $this->nonEmptyLines($text);

        return [$items, $this->listError($items, $items, $field)];
    }

    /**
     * @param array{max: int, items?: int} $field
     * @return array{0: list<array{label: string, value: string}>, 1: array{key: string, params: array<string, scalar>}|null}
     */
    private function parsePairs(string $text, array $field): array
    {
        $pairs = [];
        $parts = [];

        foreach ($this->nonEmptyLines($text) as $number => $line) {
            $split = array_map('trim', explode(self::PAIR_SEPARATOR, $line));

            if (count($split) !== 2 || $split[0] === '' || $split[1] === '') {
                return [[], ['key' => 'admin_content.errors.pair_format', 'params' => ['line' => $number + 1]]];
            }

            $pairs[] = ['label' => $split[0], 'value' => $split[1]];
            array_push($parts, $split[0], $split[1]);
        }

        return [$pairs, $this->listError($pairs, $parts, $field)];
    }

    /**
     * Za dużo pozycji albo za długa pozycja (dla par: etykieta lub wartość).
     *
     * @param list<mixed> $items
     * @param list<string> $texts
     * @param array{max: int, items?: int} $field
     * @return array{key: string, params: array<string, scalar>}|null
     */
    private function listError(array $items, array $texts, array $field): ?array
    {
        if (count($items) > ($field['items'] ?? PHP_INT_MAX)) {
            return ['key' => 'admin_content.errors.too_many_items', 'params' => ['max' => $field['items'] ?? 0]];
        }

        foreach ($texts as $text) {
            if (mb_strlen($text) > $field['max']) {
                return ['key' => 'admin_content.errors.item_too_long', 'params' => ['max' => $field['max']]];
            }
        }

        return null;
    }

    /** @return list<string> wiersze bez spacji na brzegach, bez pustych */
    private function nonEmptyLines(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', explode("\n", $text)),
            static fn (string $line): bool => $line !== '',
        ));
    }

    private function normalizeNewlines(string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", $text);
    }
}
