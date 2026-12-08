<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_store') !== '1') not_found();
$list = q('SELECT * FROM products WHERE active = 1 ORDER BY id DESC')->fetchAll();
$wa = preg_replace('/\D/', '', setting('whatsapp'));

page_start(setting('nav_store'), 'store');
?>
<div class="content">
    <h1 class="heading"><?= e(setting('nav_store')) ?></h1>
    <?php if (!$list): ?><p><?= e(setting('text_store_empty')) ?></p>
    <?php else: ?><p class="intro"><?= e($wa ? setting('text_store_intro') : 'Available at the bar.') ?></p><?php endif ?>
    <div class="grid">
    <?php foreach ($list as $p): ?>
        <article class="card">
            <div class="thumb"><?php if ($p['photo']): ?><img src="<?= e(photo_url($p['photo'])) ?>" alt="" loading="lazy"><?php else: ?><span class="mark mark-submark"></span><?php endif ?></div>
            <h2><?= e($p['title']) ?></h2>
            <p class="meta"><?= rupiah((int) $p['price']) ?></p>
            <?php if ($p['description']): ?><p><?= nl2br(e($p['description'])) ?></p><?php endif ?>
            <?php if ($wa): ?><p><a class="button" target="_blank" rel="noopener" href="<?= e('https://wa.me/' . $wa . '?text=' . rawurlencode('Hi, I would like to order: ' . $p['title'])) ?>"><?= e(setting('text_store_button')) ?><span class="sr"> <?= e($p['title']) ?></span></a></p><?php endif ?>
        </article>
    <?php endforeach ?>
    </div>
</div>
<?php page_end();
