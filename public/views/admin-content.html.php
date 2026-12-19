<?php
/**
 * Edycja tekstów serwisu (ContentController). Pola i ich reguły pochodzą z ContentEditor::FIELDS.
 *
 * @var array<string, list<array{key: string, type: string, items: int|null, rules: list<string>, value: string}>> $sections
 * @var array<string, string> $errors nazwa pola => komunikat
 * @var array{at: \DateTimeImmutable, by: string|null}|null $lastChange ostatnia zmiana w tym języku albo null
 */
// znaczniki w podpowiedziach mają zostać widoczne jako tekst, a nie zamienić się na nazwę winnicy i rok
$literal = ['site.name' => '{site.name}', 'year' => '{year}'];
$label = static fn (string $key): string => $content->text('admin_content.fields.' . str_replace('.', '_', $key));

$labels = [];
$groups = [];

foreach ($sections as $section => $definitions) {
    foreach ($definitions as $definition) {
        $name = App\Service\ContentEditor::fieldName($definition['key']);
        $hint = match ($definition['type']) {
            'lines' => $content->text('admin_content.hint_lines', ['max' => (int) $definition['items']]),
            'pairs' => $content->text('admin_content.hint_pairs', ['max' => (int) $definition['items']]),
            default => null,
        };
        $field = [
            'name' => $name,
            'type' => $definition['type'] === 'text' ? 'text' : 'textarea',
            'label' => $label($definition['key']),
            'value' => $definition['value'],
            'rules' => $definition['rules'],
            'rows' => match ($definition['type']) {
                'lines', 'pairs' => max(3, (int) $definition['items']),
                default => 4,
            },
        ];

        if ($hint !== null) {
            $field['hint'] = $hint;
        }

        $labels[$name] = $field['label'];
        $groups[$section][] = $field;
    }
}
?>
<main id="main" tabindex="-1" class="page auth">
    <section class="auth-card auth-card-wide" aria-labelledby="content-title">
        <h1 id="content-title"><?= $t('admin_content.title') ?></h1>
        <p class="auth-intro"><?= $t('admin_content.intro') ?></p>
        <div class="content-notes">
            <p class="form-hint"><?= $t('admin_content.language_note') ?></p>
            <p class="form-hint"><?= $t('admin_content.placeholders', $literal) ?></p>
            <?php if ($lastChange !== null): ?>
                <p class="form-hint"><?= $t('admin_content.last_change', [
                    'date' => $lastChange['at']->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('d.m.Y H:i'),
                    'author' => $lastChange['by'] ?? $content->text('admin_content.unknown_author'),
                ]) ?></p>
            <?php else: ?>
                <p class="form-hint"><?= $t('admin_content.defaults_only') ?></p>
            <?php endif; ?>
        </div>

        <form action="/admin/content" method="post" novalidate data-validate>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <?php require __DIR__ . '/partials/form-errors.html.php'; ?>

            <?php foreach ($groups as $section => $fields): ?>
                <fieldset>
                    <legend><?= $t('admin_content.section_' . $section) ?></legend>
                    <?php foreach ($fields as $field): ?>
                        <?php require __DIR__ . '/partials/form-field.html.php'; ?>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <button type="submit" class="button button-block"><?= $t('admin_content.save') ?></button>
        </form>

        <?php if ($lastChange !== null): ?>
            <details class="delete-confirm">
                <summary><?= $t('admin_content.reset') ?></summary>
                <form action="/admin/content/reset" method="post">
                    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                    <p><?= $t('admin_content.reset_warning') ?></p>
                    <button type="submit" class="button button-danger"><?= $t('admin_content.reset_confirm') ?></button>
                </form>
            </details>
        <?php endif; ?>
    </section>
</main>
