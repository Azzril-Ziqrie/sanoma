<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$count = fn(string $sql) => (int) q($sql)->fetchColumn();

admin_start('Ringkasan', 'index');
?>
<div class="stats">
    <a href="<?= url('admin/menu.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM menu_items') ?></strong>Menu</a>
    <a href="<?= url('admin/menu.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM menu_items WHERE available = 0') ?></strong>Menu habis</a>
    <a href="<?= url('admin/wawancara.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM interviews WHERE published = 1') ?></strong>Wawancara terbit</a>
    <a href="<?= url('admin/wawancara.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM interviews WHERE published = 0') ?></strong>Draf</a>
</div>
<p class="actions">
    <a class="btn" href="<?= url('admin/menu.php?edit=new') ?>">Tambah menu</a>
    <a class="btn" href="<?= url('admin/wawancara.php?edit=new') ?>">Tulis wawancara</a>
    <a class="btn plain" href="<?= url('admin/pengaturan.php') ?>">Ubah info toko</a>
</p>
<?php admin_end();
