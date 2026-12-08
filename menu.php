<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$groups = [];
foreach (q('SELECT * FROM menu_items ORDER BY sort, name') as $item) {
    $groups[$item['category']][] = $item;
}
$names = ordered_categories(array_map('strval', array_keys($groups)));
// A panel shows a photo from its category; without one it borrows a home slide.
$spare = q('SELECT photo FROM slides WHERE active = 1 AND photo IS NOT NULL ORDER BY sort, id')->fetchAll(PDO::FETCH_COLUMN);

page_start(setting('nav_menu'), 'menu');
?>
<div class="content menu">
    <h1 class="sr"><?= e(setting('nav_menu')) ?></h1>
    <?php if (!$groups): ?><p class="menu-empty"><?= e(setting('text_menu_empty')) ?></p><?php else: ?>
    <nav class="panels" aria-label="Menu categories">
        <?php foreach ($names as $n => $cat):
            $photo = array_values(array_filter(array_column($groups[$cat], 'photo')))[0] ?? ($spare ? $spare[$n % count($spare)] : null); ?>
        <a class="panel" href="#cat-<?= $n + 1 ?>">
            <?php if ($photo): ?><img src="<?= e(photo_url($photo)) ?>" alt=""><?php endif ?>
            <span class="panel-button" aria-hidden="true">View menu</span>
            <span class="panel-name"><?= e($cat) ?></span>
            <span class="panel-count"><?= count($groups[$cat]) ?> <?= count($groups[$cat]) === 1 ? 'item' : 'items' ?></span>
        </a>
        <?php endforeach ?>
    </nav>

    <?php foreach ($names as $n => $cat): ?>
    <section class="course" id="cat-<?= $n + 1 ?>" aria-labelledby="title-<?= $n + 1 ?>">
        <h2 id="title-<?= $n + 1 ?>"><?= e($cat) ?></h2>
        <ul>
        <?php foreach ($groups[$cat] as $item): ?>
            <li class="dish<?= $item['available'] ? '' : ' soldout' ?>">
                <?php if ($item['photo']): ?><img src="<?= e(photo_url($item['photo'])) ?>" alt="" loading="lazy" width="80" height="80"><?php endif ?>
                <div>
                    <div class="line"><h3><?= e($item['name']) ?></h3><span class="price"><?= rupiah((int) $item['price']) ?></span></div>
                    <?php if ($item['description']): ?><p class="desc"><?= e($item['description']) ?></p><?php endif ?>
                    <?php if (!$item['available']): ?><span class="tag">Sold out</span>
                    <?php elseif ($item['featured']): ?><span class="tag">Favourite</span><?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
        </ul>
    </section>
    <?php endforeach ?>
    <?php endif ?>
</div>
<?php page_end();
