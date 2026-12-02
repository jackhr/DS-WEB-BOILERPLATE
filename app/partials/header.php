<?php
/*
 * Page header: <head>, logo and the main menu. Each page sets $page, $title and $description
 * (and $path, its own URL; null for no canonical tag) before including this file.
 */
$siteName = (string) Core\Config::get('app.name', '');
$description = $description ?? '';
$path = $path ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e(url($path ?? '/')) ?>">
<?php if ($path !== null) { ?>
    <link rel="canonical" href="<?= e(url($path)) ?>">
<?php } ?>
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <script src="<?= e(asset('js/site.js')) ?>" defer></script>
</head>
<body id="<?= e($page) ?>-page">

    <header class="site-header">
        <a href="/" class="logo"><?= e($siteName) ?></a>
        <nav>
            <a href="/"<?php if ($page === 'home') { ?> class="current"<?php } ?>>Home</a>
        </nav>
    </header>

    <main>
