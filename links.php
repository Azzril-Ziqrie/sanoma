<?php
// Link-in-bio page for social media profiles. Content is managed in admin/links.php.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$links = q('SELECT * FROM links WHERE active = 1 ORDER BY sort, id')->fetchAll();
$title = setting('links_title');
$photo = setting('links_photo');
$site = setting('site_name');

function bio_href(string $address): string
{
    return preg_match('#^[a-z]+:#i', $address) ? $address : url($address === 'index.php' ? '' : $address);
}

/** Links that leave the site open in a new tab. */
function bio_attrs(string $address): string
{
    return 'href="' . e(bio_href($address)) . '"' . (preg_match('#^https?:#i', $address) ? ' target="_blank" rel="noopener"' : '');
}

function bio_text(array $link): string
{
    return '<span class="bio-title">' . e($link['title']) . '</span>'
        . ($link['subtitle'] !== '' ? '<span class="bio-sub">' . e($link['subtitle']) . '</span>' : '');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e("Links — $site") ?></title>
<meta name="description" content="<?= e(setting('description')) ?>">
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<style><?= accent_style() ?></style>
</head>
<body class="bio">
<header class="bio-head"><div><a class="logo" href="<?= url() ?>"><?= setting('logo') ? logo_mark() : '<span class="mark mark-wordmark" role="img" aria-label="' . e($site) . '"></span>' ?></a></div></header>
<main>
    <?php if ($title !== ''): ?><h1><?= e($title) ?></h1><?php else: ?><h1 class="sr"><?= e($site) ?></h1><?php endif ?>
    <?php if ($photo): ?><img class="bio-photo" src="<?= e(photo_url($photo)) ?>" alt=""><?php else: ?><div class="bio-photo bio-brand"><span class="mark mark-submark"></span></div><?php endif ?>
    <ul class="bio-list">
    <?php foreach ($links as $link): $children = sub_links($link['children']) ?? []; ?>
        <li>
        <?php if ($children): ?>
            <details>
                <summary><?= bio_text($link) ?></summary>
                <ul>
                    <?php if ($link['url'] !== ''): ?><li><a <?= bio_attrs($link['url']) ?>><?= e($link['title']) ?></a></li><?php endif ?>
                    <?php foreach ($children as [$label, $address]): ?><li><a <?= bio_attrs($address) ?>><?= e($label) ?></a></li><?php endforeach ?>
                </ul>
            </details>
        <?php else: ?>
            <a class="bio-link" <?= bio_attrs($link['url']) ?>><?= bio_text($link) ?></a>
        <?php endif ?>
        </li>
    <?php endforeach ?>
    </ul>
</main>
</body>
</html>
