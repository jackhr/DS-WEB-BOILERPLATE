<?php
/** @var string $title @var string $content @var array|null $user @var list<array{type:string,message:string}> $flash @var string $siteName */
// This site's admin layout and menu. Add a link here for each screen in app/admin/routes.php.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> · <?= e($siteName) ?> admin</title>
    <link rel="stylesheet" href="<?= e(admin_asset('admin.css')) ?>">
    <script src="<?= e(admin_asset('admin.js')) ?>" defer></script>
</head>
<body>
<header class="admin-header">
    <a class="admin-brand" href="/admin"><?= e($siteName) ?> admin</a>
    <?php if ($user !== null): ?>
        <nav class="admin-nav">
            <a href="/admin/example">Example</a>
            <a href="/admin/users">Admin users</a>
            <a href="/admin/audit">Audit log</a>
            <a href="/admin/password">Password</a>
            <form method="post" action="/admin/logout" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="link">Log out (<?= e($user['name']) ?>)</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="admin-main">
    <?php foreach ($flash as $message): ?>
        <p class="flash flash-<?= e($message['type']) ?>"><?= e($message['message']) ?></p>
    <?php endforeach; ?>
    <?= $content /* already-escaped HTML from the screen's own template */ ?>
</main>
</body>
</html>
