<?php
/**
 * Przełącznik jednej preferencji w nagłówku (język, waluta): bieżąca opcja jest tekstem
 * z aria-current, pozostałe są odsyłaczami.
 *
 * @var string $switcherLabel opis listy dla czytników ekranu
 * @var string $switcherClass dodatkowa klasa CSS listy
 * @var list<array{label: string, href: string, current: bool, lang?: string}> $switcherOptions
 */
?>
<ul class="lang-switch<?= $switcherClass !== '' ? ' ' . $e($switcherClass) : '' ?>" aria-label="<?= $e($switcherLabel) ?>">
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
