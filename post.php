<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$post = q('SELECT * FROM posts WHERE slug = ?', [$slug])->fetch();
if (setting('show_blog') !== '1' && !logged_in()) not_found();
// Drafts can be previewed by a logged in admin only.
if (!$post || (!$post['published'] && !logged_in())) not_found();

page_start($post['title'], 'blog', 'paper', $post['intro']);
?>
<article class="content article">
    <?php if (!$post['published']): ?><p class="draft">Draft preview. Visitors cannot see this yet.</p><?php endif ?>
    <header>
        <h1><?= e($post['title']) ?></h1>
        <p><?= e(implode(' · ', array_filter([$post['name'], format_date($post['date'])]))) ?></p>
    </header>
    <?php if ($post['photo']): ?><img class="cover" src="<?= e(photo_url($post['photo'])) ?>" alt=""><?php endif ?>
    <?php if ($post['intro']): ?><p class="lead"><?= nl2br(e($post['intro'])) ?></p><?php endif ?>
    <div class="body"><?= body_html($post['body']) ?></div>
    <?php if ($post['quote']): ?><blockquote>“<?= e($post['quote']) ?>”</blockquote><?php endif ?>

    <?php foreach (qa_list($post['qa']) as $pair): ?>
        <section class="qa">
            <h2><?= e($pair['q'] ?? '') ?></h2>
            <p><?= nl2br(e($pair['a'] ?? '')) ?></p>
        </section>
    <?php endforeach ?>

    <p><a class="u" href="<?= url('journal.php') ?>">← <?= e(setting('nav_blog')) ?></a></p>
</article>
<?php page_end();
