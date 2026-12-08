<?php
http_response_code(503);
header('Retry-After: 86400');
header('Cache-Control: no-store');
$photo = setting('lock_photo');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title><?= e(setting('lock_title') . ' — ' . setting('site_name')) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<style><?= accent_style() ?></style>
</head>
<body class="theme-photo">
<main class="lock">
    <?php if ($photo): ?><img class="lock-bg" src="<?= e(photo_url($photo)) ?>" alt=""><?php endif ?>
    <div>
        <?php if (setting('logo')): ?><img class="lock-logo" src="<?= e(photo_url(setting('logo'))) ?>" alt="<?= e(setting('site_name')) ?>">
        <?php else: ?><span class="mark mark-submark lock-logo" role="img" aria-label="<?= e(setting('site_name')) ?>"></span><?php endif ?>
        <h1><?= e(setting('lock_title')) ?></h1>
        <p><?= nl2br(e(setting('lock_message'))) ?></p>
        <?php if (setting('lock_password') !== ''): ?>
        <form class="lock-form" method="post">
            <?= csrf_field() ?>
            <input type="password" name="lock_password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
            <button class="button">Enter</button>
            <?php if ($wrong): ?><p role="alert">Wrong password. Try again.</p><?php endif ?>
        </form>
        <?php endif ?>
        <?php
        require_once __DIR__ . '/layout.php';
        foreach (social_links() as $label => $href): ?><a class="button" href="<?= e($href) ?>" target="_blank" rel="noopener"><?= $label ?></a> <?php endforeach ?>
    </div>
</main>
</body>
</html>
