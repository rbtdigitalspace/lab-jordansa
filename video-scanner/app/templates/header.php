<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' · ' . APP_NAME : APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= e(APP_VERSION) ?>">
</head>
<body>
<header class="site-header">
    <div class="container">
        <h1><?= e(APP_NAME) ?></h1>
        <p>Analiza páginas públicas y detecta los videos que declaran en su HTML.</p>
    </div>
</header>

<main class="container">
