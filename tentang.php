<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_tentang') !== '1') not_found();
page_start(setting('nav_tentang'), 'tentang');
$photo = setting('about_photo');
$maps = safe_link(setting('maps_url'));
?>
<div class="content article">
    <h1 class="<?= setting('about_title') === '' ? 'sr' : 'title' ?>"><?= e(setting('about_title') ?: setting('nav_tentang')) ?></h1>
    <?php if ($photo): ?>
        <img class="cover" src="<?= e(photo_url($photo)) ?>" alt="Suasana <?= e(setting('site_name')) ?>">
    <?php else: ?>
        <div class="banner"><span class="mark mark-stacked"></span></div>
    <?php endif ?>
    <p class="lead"><?= nl2br(e(setting('about'))) ?></p>

    <section class="visit">
        <div><h2><?= e(setting('hours_title')) ?></h2><p><?= nl2br(e(setting('hours'))) ?></p></div>
        <div><h2><?= e(setting('location_title')) ?></h2><p><?= nl2br(e(setting('address'))) ?></p>
            <?php if ($maps): ?><p><a class="u" href="<?= e($maps) ?>" target="_blank" rel="noopener">Buka di Google Maps</a></p><?php endif ?>
        </div>
    </section>
    <?php if (social_links()): ?>
        <p class="contact"><?php foreach (social_links() as $label => $href): ?><a class="button" href="<?= e($href) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?></p>
    <?php endif ?>
</div>
<?php page_end();
