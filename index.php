<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$hero = setting('hero');
$slides = q('SELECT * FROM slides WHERE active = 1 AND photo IS NOT NULL ORDER BY sort, id')->fetchAll();

page_start('', '', 'photo');
?>
<h1 class="sr"><?= e(setting('site_name') . ' — ' . setting('tagline')) ?></h1>
<div class="cover-screen">
    <?php if ($slides): ?>
        <div class="slides" data-seconds="<?= max(3, (int) setting('slide_seconds')) ?>" aria-roledescription="carousel" aria-label="Photos">
        <?php foreach ($slides as $n => $slide): $link = safe_link($slide['url']); ?>
            <figure class="slide<?= $n ? '' : ' on' ?>">
                <img src="<?= e(photo_url($slide['photo'])) ?>" alt="<?= e($slide['title']) ?>"<?= $n ? ' loading="lazy"' : '' ?>>
                <?php if ($slide['title'] !== '' || $link): ?><figcaption><?php if ($link): ?><a href="<?= e($link) ?>"><?= e($slide['title'] ?: 'More') ?> →</a><?php else: ?><?= e($slide['title']) ?><?php endif ?></figcaption><?php endif ?>
            </figure>
        <?php endforeach ?>
        <?php if (count($slides) > 1): ?>
            <div class="controls" hidden>
                <button type="button" data-step="-1" aria-label="Previous photo">‹</button>
                <button type="button" data-play>Pause</button>
                <button type="button" data-step="1" aria-label="Next photo">›</button>
            </div>
        <?php endif ?>
        </div>
    <?php elseif ($hero): ?>
        <div class="hero" style="background-image:url('<?= e(photo_url($hero)) ?>')"></div>
    <?php else: ?>
        <div class="hero hero-brand"><span class="mark mark-submark"></span></div>
    <?php endif ?>
</div>
<?php page_end();
