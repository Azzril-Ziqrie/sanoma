<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$i = q('SELECT * FROM interviews WHERE slug = ?', [$slug])->fetch();
if (setting('show_barista') !== '1' && !logged_in()) not_found();
// Drafts can be previewed by a logged in admin only.
if (!$i || (!$i['published'] && !logged_in())) not_found();

page_start($i['title'], 'barista', 'paper', $i['intro']);
?>
<article class="content article">
    <?php if (!$i['published']): ?><p class="draft">Pratinjau draf — belum tampil untuk pengunjung.</p><?php endif ?>
    <header>
        <h1><?= e($i['title']) ?></h1>
        <p><?= e(implode(' · ', array_filter([$i['name'], $i['role'], tanggal($i['date'])]))) ?></p>
    </header>
    <?php if ($i['photo']): ?><img class="cover" src="<?= e(photo_url($i['photo'])) ?>" alt="<?= e($i['name']) ?>"><?php endif ?>
    <?php if ($i['intro']): ?><p class="lead"><?= nl2br(e($i['intro'])) ?></p><?php endif ?>
    <?php if ($i['quote']): ?><blockquote>“<?= e($i['quote']) ?>”</blockquote><?php endif ?>

    <?php foreach (qa_list($i['qa']) as $pair): ?>
        <section class="qa">
            <h2><?= e($pair['q'] ?? '') ?></h2>
            <p><?= nl2br(e($pair['a'] ?? '')) ?></p>
        </section>
    <?php endforeach ?>

    <?php if ($i['favorite']): ?><p class="fav">Racikan favorit <?= e($i['name']) ?>: <strong><?= e($i['favorite']) ?></strong></p><?php endif ?>
    <p><a class="u" href="<?= url('barista.php') ?>">← Semua wawancara</a></p>
</article>
<?php page_end();
