<?php
/**
 * Ogólny błąd całego formularza (np. zły adres lub hasło, limit prób), nad podsumowaniem błędów pól.
 *
 * @var string|null $formError
 */
?>
<?php if (($formError ?? null) !== null): ?>
    <div class="form-errors" role="alert">
        <p class="form-errors-title"><?= $e($formError) ?></p>
    </div>
<?php endif; ?>
