<?php
/**
 * Przełącznik jednej preferencji w nagłówku (język, waluta) jako pole rozwijane: <summary> pokazuje
 * bieżącą opcję, a lista pod nim zawiera odsyłacze do pozostałych. <details> działa bez JavaScriptu;
 * js/modules/switcher-menu.js tylko zamyka listę klawiszem Escape i kliknięciem obok.
 * Odsyłacze zamiast <select> z automatycznym przejściem, bo zmiana strony przy wyborze opcji
 * łamie WCAG 3.2.2 (On Input), a strzałki na zamkniętym polu od razu przeładowywałyby stronę.
 *
 * @var string $switcherLabel nazwa przełącznika (np. „Język”), część dostępnej nazwy przycisku
 * @var string $switcherClass dodatkowa klasa CSS
 * @var list<array{label: string, href: string, current: bool, lang?: string}> $switcherOptions
 */
$currentOption = current(array_filter($switcherOptions, static fn (array $option): bool => $option['current']))
    ?: $switcherOptions[0];
?>
<details class="switcher<?= $switcherClass !== '' ? ' ' . $e($switcherClass) : '' ?>" data-switcher>
    <summary aria-label="<?= $e($switcherLabel . ': ' . $currentOption['label']) ?>">
        <span<?= isset($currentOption['lang']) ? ' lang="' . $e($currentOption['lang']) . '"' : '' ?>><?= $e($currentOption['label']) ?></span>
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 9l5 5 5-5z"/></svg>
    </summary>
    <ul class="switcher-menu" aria-label="<?= $e($switcherLabel) ?>">
        <?php foreach ($switcherOptions as $option): ?>
            <?php $langAttributes = isset($option['lang']) ? ' lang="' . $e($option['lang']) . '"' : ''; ?>
            <li>
                <?php if ($option['current']): ?>
                    <span<?= $langAttributes ?> aria-current="true"><?= $e($option['label']) ?></span>
                <?php else: ?>
                    <a href="<?= $e($option['href']) ?>"<?= $langAttributes ?><?= isset($option['lang']) ? ' hreflang="' . $e($option['lang']) . '"' : '' ?>><?= $e($option['label']) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</details>
