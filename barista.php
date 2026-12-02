<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_barista') !== '1') not_found();
$list = q('SELECT * FROM interviews WHERE published = 1 ORDER BY date DESC, id DESC')->fetchAll();

page_start(setting('nav_barista'), 'barista');
?>
<div class="content">
    <h1 class="sr"><?= e(setting('nav_barista')) ?></h1>
    <?php if (!$list): ?><p>Wawancara pertama segera terbit.</p><?php endif ?>
    <div class="masonry">
    <?php foreach ($list as $i): ?>
        <article class="story">
            <a href="<?= url('wawancara.php?slug=' . rawurlencode($i['slug'])) ?>">
                <div class="thumb">
                    <?php if ($i['photo']): ?>
                        <img src="<?= e(photo_url($i['photo'])) ?>" alt="<?= e($i['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="mark mark-submark"></span>
                    <?php endif ?>
                </div>
                <h2><?= e($i['title']) ?></h2>
                <p><?= e(implode(' · ', array_filter([$i['name'], $i['role']]))) ?></p>
                <time datetime="<?= e($i['date']) ?>"><?= e(tanggal($i['date'])) ?></time>
            </a>
        </article>
    <?php endforeach ?>
    </div>
</div>
<?php page_end();
