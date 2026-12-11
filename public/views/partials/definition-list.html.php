<?php
/**
 * Lista definicji "etykieta – wartość"; pomija pozycje bez wartości.
 *
 * @var array<string, string|int|float|null> $definitions klucz tłumaczenia etykiety => wartość
 * @var string $definitionClass klasa CSS listy <dl>
 */
?>
<dl class="<?= $e($definitionClass) ?>">
    <?php foreach ($definitions as $labelKey => $value): ?>
        <?php if ($value !== null && $value !== ''): ?>
            <div>
                <dt><?= $t($labelKey) ?></dt>
                <dd><?= $e($value) ?></dd>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</dl>
