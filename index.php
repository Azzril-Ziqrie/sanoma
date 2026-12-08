<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$hero = setting('hero');

page_start('', '', 'photo');
?>
<h1 class="sr"><?= e(setting('site_name') . ' — ' . setting('tagline')) ?></h1>
<div class="cover-screen">
    <?php if ($hero): ?>
        <div class="hero" style="background-image:url('<?= e(photo_url($hero)) ?>')"></div>
    <?php else: ?>
        <div class="hero hero-brand"><span class="mark mark-submark"></span></div>
    <?php endif ?>
</div>
<?php page_end();
