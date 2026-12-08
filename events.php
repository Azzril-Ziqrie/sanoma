<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_events') !== '1') not_found();
// Upcoming only; past events drop off by themselves.
$list = q('SELECT * FROM events WHERE active = 1 AND date >= ? ORDER BY date, time', [date('Y-m-d')])->fetchAll();

page_start(setting('nav_events'), 'events');
?>
<div class="content">
    <h1 class="heading"><?= e(setting('nav_events')) ?></h1>
    <?php if (!$list): ?><p><?= e(setting('text_events_empty')) ?></p><?php endif ?>
    <div class="grid">
    <?php foreach ($list as $ev): ?>
        <article class="card">
            <div class="thumb"><?php if ($ev['photo']): ?><img src="<?= e(photo_url($ev['photo'])) ?>" alt="" loading="lazy"><?php else: ?><span class="mark mark-submark"></span><?php endif ?></div>
            <h2><?= e($ev['title']) ?></h2>
            <p class="meta"><?= e(implode(' · ', array_filter([format_date($ev['date']), $ev['time']]))) ?></p>
            <?php if ($ev['description']): ?><p><?= nl2br(e($ev['description'])) ?></p><?php endif ?>
        </article>
    <?php endforeach ?>
    </div>
</div>
<?php page_end();
