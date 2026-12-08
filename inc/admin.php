<?php
declare(strict_types=1);

function admin_start(string $title, string $active = '', bool $bare = false): void
{
    $nav = ['index' => 'Ringkasan', 'menu' => 'Menu', 'blog' => 'Blogs', 'links' => 'Link bio', 'pengaturan' => 'Pengaturan'];
    $flash = flash();
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="noindex">
<title><?= e($title) ?> — Dashboard <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
<style><?= accent_style() ?></style>
</head>
<body class="<?= $bare ? 'bare' : '' ?>">
<?php if (!$bare): ?>
<aside>
    <a class="logo" href="<?= url('admin/index.php') ?>" aria-label="Dashboard Sanōma"></a>
    <nav>
        <?php foreach ($nav as $key => $label): ?>
            <a href="<?= url("admin/$key.php") ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach ?>
    </nav>
    <div class="foot">
        <a href="<?= url() ?>" target="_blank">Lihat website ↗</a>
        <form method="post" action="<?= url('admin/logout.php') ?>"><?= csrf_field() ?><button class="link">Keluar</button></form>
    </div>
</aside>
<?php endif ?>
<main id="main">
    <?php if ($bare): ?><div class="logo"></div><?php endif ?>
    <h1><?= e($title) ?></h1>
    <?php if ($flash): ?><p class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p><?php endif ?>
<?php
}

function admin_end(): void
{
    ?>
</main>
<dialog id="confirm" aria-labelledby="confirm-title">
    <h2 id="confirm-title"></h2>
    <p>Tindakan ini tidak bisa dibatalkan.</p>
    <form method="dialog">
        <button class="btn plain" value="no" autofocus>Batal</button>
        <button class="btn destructive" value="yes">Hapus</button>
    </form>
</dialog>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
<?php
}

function show_error(string $error): void
{
    if ($error) echo '<p class="flash err" role="alert">' . e($error) . '</p>';
}

function switch_field(string $name, string $label, bool $on, string $hint = ''): void
{
    ?>
    <label class="switch">
        <span><?= e($label) ?><?php if ($hint): ?><small><?= e($hint) ?></small><?php endif ?></span>
        <input type="checkbox" role="switch" name="<?= $name ?>" value="1"<?= $on ? ' checked' : '' ?>>
    </label>
    <?php
}

function text_field(string $name, string $label, string $value, string $extra = ''): void
{
    ?>
    <div class="field"><label for="<?= $name ?>"><?= e($label) ?></label><input id="<?= $name ?>" name="<?= $name ?>" value="<?= e($value) ?>" <?= $extra ?>></div>
    <?php
}

/** File input with preview of the current photo and an option to remove it. */
function photo_field(string $field, string $label, ?string $current, string $accept = 'image/jpeg,image/png,image/webp', string $hint = 'JPG, PNG, atau WEBP. Maksimal 10 MB.'): void
{
    ?>
    <div class="field">
        <label for="<?= $field ?>"><?= e($label) ?></label>
        <?php if ($current): ?>
            <img class="preview" src="<?= e(photo_url($current)) ?>" alt="Foto saat ini">
            <label class="check"><input type="checkbox" name="remove_<?= $field ?>" value="1"> Hapus foto ini</label>
        <?php endif ?>
        <img class="preview" data-preview-for="<?= $field ?>" alt="Pratinjau foto baru" hidden>
        <input type="file" id="<?= $field ?>" name="<?= $field ?>" accept="<?= $accept ?>">
        <small><?= e($hint) ?></small>
    </div>
    <?php
}

/** Returns [new value, old file to delete after the DB write succeeded]. */
function photo_change(string $field, ?string $current, string $upload = 'upload_image'): array
{
    $new = $upload($field);
    if ($new) return [$new, $current];
    if (!empty($_POST["remove_$field"])) return [null, $current];
    return [$current, null];
}
