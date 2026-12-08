<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_press') !== '1') not_found();
$list = q('SELECT * FROM press WHERE active = 1 ORDER BY date DESC, id DESC')->fetchAll();

page_start(setting('nav_press'), 'press');
?>
<div class="content">
    <h1 class="heading"><?= e(setting('nav_press')) ?></h1>
    <?php if (!$list): ?><p><?= e(setting('text_press_empty')) ?></p><?php endif ?>
    <div class="grid">
    <?php foreach ($list as $p): $link = safe_link($p['url']); ?>
        <article class="card">
            <?php if ($p['photo']): ?><div class="thumb"><img src="<?= e(photo_url($p['photo'])) ?>" alt="" loading="lazy"></div><?php endif ?>
            <h2><?= e($p['title']) ?></h2>
            <p class="meta"><?= e(implode(' · ', array_filter([$p['outlet'], format_date($p['date'])]))) ?></p>
            <?php if ($link): ?><p><a class="u" href="<?= e($link) ?>" target="_blank" rel="noopener">Read the article<span class="sr">: <?= e($p['title']) ?></span></a></p><?php endif ?>
        </article>
    <?php endforeach ?>
    </div>
</div>
<?php page_end();
