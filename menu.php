<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$groups = [];
foreach (q('SELECT * FROM menu_items ORDER BY sort, name') as $item) {
    $groups[$item['category']][] = $item;
}

$sorted = [];
foreach (ordered_categories(array_map('strval', array_keys($groups))) as $cat) $sorted[$cat] = $groups[$cat];
$groups = $sorted;

page_start(setting('nav_menu'), 'menu');
?>
<div class="content">
    <h1 class="sr"><?= e(setting('nav_menu')) ?></h1>
    <?php if (!$groups): ?><p><?= e(setting('text_menu_empty')) ?></p><?php endif ?>

    <?php if (count($groups) > 1): ?>
    <div class="filters" role="group" aria-label="Filter by category" hidden>
        <button type="button" data-filter="" aria-pressed="true">All</button>
        <?php foreach (array_keys($groups) as $cat): ?>
            <button type="button" data-filter="<?= e((string) $cat) ?>" aria-pressed="false"><?= e((string) $cat) ?></button>
        <?php endforeach ?>
    </div>
    <?php endif ?>

    <?php foreach ($groups as $cat => $items): ?>
    <section class="group" data-category="<?= e((string) $cat) ?>">
        <h2><?= e((string) $cat) ?></h2>
        <ul class="list">
        <?php foreach ($items as $item): ?>
            <li class="item<?= $item['available'] ? '' : ' soldout' ?>">
                <details name="menu">
                    <summary>
                        <span class="row">
                            <span class="title">
                                <h3><?= e($item['name']) ?></h3>
                                <?php if (!$item['available']): ?><span class="tag">Sold out</span>
                                <?php elseif ($item['featured']): ?><span class="tag">Favourite</span><?php endif ?>
                            </span>
                            <span class="price"><?= rupiah((int) $item['price']) ?></span>
                        </span>
                        <?php if ($item['description']): ?><span class="desc"><?= e($item['description']) ?></span><?php endif ?>
                    </summary>
                    <?php if ($item['photo']): ?>
                        <div class="thumb"><img src="<?= e(photo_url($item['photo'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy"></div>
                    <?php else: ?>
                        <figure class="nophoto"><div class="thumb"><span class="mark mark-submark"></span></div><figcaption>No photo yet.</figcaption></figure>
                    <?php endif ?>
                </details>
            </li>
        <?php endforeach ?>
        </ul>
    </section>
    <?php endforeach ?>
</div>
<?php page_end();
