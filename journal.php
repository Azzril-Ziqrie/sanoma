<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_blog') !== '1') not_found();
$list = q('SELECT * FROM posts WHERE published = 1 ORDER BY date DESC, id DESC')->fetchAll();

page_start(setting('nav_blog'), 'blog');
?>
<div class="content">
    <h1 class="sr"><?= e(setting('nav_blog')) ?></h1>
    <?php if (!$list): ?><p><?= e(setting('text_blog_empty')) ?></p><?php endif ?>
    <div class="masonry">
    <?php foreach ($list as $post): ?>
        <article class="story">
            <a href="<?= url('post.php?slug=' . rawurlencode($post['slug'])) ?>">
                <div class="thumb">
                    <?php if ($post['photo']): ?>
                        <img src="<?= e(photo_url($post['photo'])) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="mark mark-submark"></span>
                    <?php endif ?>
                </div>
                <h2><?= e($post['title']) ?></h2>
                <?php if ($post['name']): ?><p><?= e($post['name']) ?></p><?php endif ?>
                <time datetime="<?= e($post['date']) ?>"><?= e(format_date($post['date'])) ?></time>
            </a>
        </article>
    <?php endforeach ?>
    </div>
</div>
<?php page_end();
