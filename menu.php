<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$groups = [];
foreach (q('SELECT * FROM menu_items ORDER BY sort, name') as $item) {
    $groups[$item['category']][] = $item;
}
$names = ordered_categories(array_map('strval', array_keys($groups)));

page_start(setting('nav_menu'), 'menu');
?>
<div class="content">
    <h1 class="sr"><?= e(setting('nav_menu')) ?></h1>
    <?php if (!$groups): ?><p><?= e(setting('text_menu_empty')) ?></p><?php else: ?>
    <div class="menubook">
        <nav class="marks" aria-label="Menu categories">
            <?php foreach ($names as $n => $cat): ?><a href="#page-<?= $n + 1 ?>"><?= e($cat) ?></a><?php endforeach ?>
        </nav>

        <div class="book" tabindex="0" role="region" aria-label="Menu book, swipe or use the arrow keys">
            <section class="leaf leaf-cover">
                <span class="mark mark-submark"></span>
                <p class="cover-title"><?= e(setting('nav_menu')) ?></p>
                <p><?= e(setting('tagline')) ?></p>
            </section>

            <?php foreach ($names as $n => $cat): ?>
            <section class="leaf" id="page-<?= $n + 1 ?>" aria-labelledby="cat-<?= $n + 1 ?>">
                <h2 id="cat-<?= $n + 1 ?>"><?= e($cat) ?></h2>
                <ul>
                <?php foreach ($groups[$cat] as $item): ?>
                    <li class="dish<?= $item['available'] ? '' : ' soldout' ?>">
                        <?php if ($item['photo']): ?><img src="<?= e(photo_url($item['photo'])) ?>" alt="" loading="lazy" width="72" height="72"><?php endif ?>
                        <div>
                            <div class="line"><h3><?= e($item['name']) ?></h3><span class="dots" aria-hidden="true"></span><span class="price"><?= rupiah((int) $item['price']) ?></span></div>
                            <?php if ($item['description']): ?><p class="desc"><?= e($item['description']) ?></p><?php endif ?>
                            <?php if (!$item['available']): ?><span class="tag">Sold out</span>
                            <?php elseif ($item['featured']): ?><span class="tag">Favourite</span><?php endif ?>
                        </div>
                    </li>
                <?php endforeach ?>
                </ul>
                <p class="folio" aria-hidden="true"><?= $n + 1 ?></p>
            </section>
            <?php endforeach ?>

            <section class="leaf leaf-back">
                <h2><?= e(setting('hours_title')) ?></h2>
                <p><?= nl2br(e(setting('hours'))) ?></p>
                <h2><?= e(setting('location_title')) ?></h2>
                <p><?= nl2br(e(setting('address'))) ?></p>
            </section>
        </div>

        <div class="turn" hidden>
            <button type="button" data-turn="-1">&larr; Previous</button>
            <button type="button" data-turn="1">Next &rarr;</button>
        </div>
    </div>
    <?php endif ?>
</div>
<?php page_end();
