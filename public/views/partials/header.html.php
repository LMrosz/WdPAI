<header class="site-header">
    <div class="page actions">
        <p class="brand"><a href="/"><?= $t('site.name') ?></a> <small><?= $t('site.tagline') ?></small></p>
        <?php /* na telefonie przycisk zwija nawigację i przełączniki (js/modules/mobile-menu.js); bez JavaScriptu jest ukryty, a menu rozwinięte */ ?>
        <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="site-menu" data-menu-toggle>
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18v2H3zM3 11h18v2H3zM3 16h18v2H3z"/></svg>
            <span><?= $t('nav.menu') ?></span>
        </button>
        <div class="header-menu" id="site-menu">
            <nav aria-label="<?= $t('nav.label') ?>">
                <ul>
                    <li><a href="/"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>><?= $t('nav.home') ?></a></li>
                    <li><a href="/wines"<?= $activePage === 'wines' ? ' aria-current="page"' : '' ?>><?= $t('nav.wines') ?></a></li>
                    <li><a href="/tastings"<?= $activePage === 'tastings' ? ' aria-current="page"' : '' ?>><?= $t('nav.tastings') ?></a></li>
                    <li><a href="/about"<?= $activePage === 'about' ? ' aria-current="page"' : '' ?>><?= $t('nav.about') ?></a></li>
                    <?php if ($authUser !== null): ?>
                        <?php if ($canManageUsers): ?>
                            <li><a href="/admin/users"<?= $activePage === 'admin' ? ' aria-current="page"' : '' ?>><?= $t('nav.admin') ?></a></li>
                        <?php endif; ?>
                        <?php if ($canManageContent): ?>
                            <li><a href="/admin/content"<?= $activePage === 'content' ? ' aria-current="page"' : '' ?>><?= $t('nav.content') ?></a></li>
                        <?php endif; ?>
                        <li><a href="/account"<?= $activePage === 'account' ? ' aria-current="page"' : '' ?>><?= $t('nav.account') ?></a></li>
                        <li>
                            <form action="/logout" method="post" class="logout-form">
                                <?php require __DIR__ . '/csrf-field.html.php'; ?>
                                <button type="submit" class="link-button"><?= $t('nav.logout') ?></button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a href="/login"<?= $activePage === 'login' ? ' aria-current="page"' : '' ?>><?= $t('nav.login') ?></a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="header-tools">
                <?php
                $returnQuery = '?return=' . rawurlencode($currentPath);
                $switcherLabel = $content->text('lang.label');
                $switcherClass = '';
                $switcherOptions = array_map(
                    static fn (string $code): array => [
                        'label' => $content->text('lang.' . $code),
                        'href' => '/language/' . $code . $returnQuery,
                        'current' => $code === $locale,
                        'lang' => $code,
                    ],
                    ['pl', 'en'],
                );
                require __DIR__ . '/switcher.html.php';
                ?>
                <?php if (count($currencies) > 1): ?>
                    <?php
                    $switcherLabel = $content->text('currency.label');
                    $switcherClass = 'currency-switch';
                    $switcherOptions = array_map(
                        static fn (App\Model\Currency $option): array => [
                            'label' => $option->code,
                            'href' => '/currency/' . $option->code . $returnQuery,
                            'current' => $option->code === $currency->code,
                        ],
                        $currencies,
                    );
                    require __DIR__ . '/switcher.html.php';
                    ?>
                <?php endif; ?>
                <button type="button" class="theme-toggle"
                    data-toggle-label="<?= $t('theme.toggle') ?>"
                    data-switch-to="<?= $t('theme.switch_to') ?>"
                    data-mode-system="<?= $t('theme.mode_system') ?>"
                    data-mode-light="<?= $t('theme.mode_light') ?>"
                    data-mode-dark="<?= $t('theme.mode_dark') ?>"
                    aria-label="<?= $t('theme.toggle') ?>: <?= $t('theme.mode_system') ?>"
                    title="<?= $t('theme.toggle') ?>: <?= $t('theme.mode_system') ?>">
                    <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM11 1h2v3h-2zM11 20h2v3h-2zM1 11h3v2H1zM20 11h3v2h-3zM4.2 5.6l1.4-1.4 2.1 2.1-1.4 1.4zM16.3 17.7l1.4-1.4 2.1 2.1-1.4 1.4zM4.2 18.4l2.1-2.1 1.4 1.4-2.1 2.1zM16.3 6.3l2.1-2.1 1.4 1.4-2.1 2.1z"/></svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    <svg class="icon-system" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M3 4h18a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1h-7v2h3v2H7v-2h3v-2H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zM4 6v9h16V6z"/></svg>
                </button>
            </div>
        </div>
    </div>
</header>
