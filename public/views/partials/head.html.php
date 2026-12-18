<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <?php /* synchronicznie i przed CSS: motyw ustawiony przed pierwszym renderem (bez błysku jasnego tła) */ ?>
    <script src="/js/theme-init.js?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/js/theme-init.js') ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&amp;family=Plus+Jakarta+Sans:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/css/style.css') ?>">
</head>
