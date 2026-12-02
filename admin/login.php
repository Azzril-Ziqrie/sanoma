<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';

if (!has_user()) redirect('admin/setup.php');
if (logged_in()) redirect('admin/index.php');

$error = '';
if (is_post()) {
    csrf_check();
    $row = q('SELECT * FROM users WHERE username = ?', [post('username')])->fetch();
    if ($row && password_verify((string) ($_POST['password'] ?? ''), $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $row['id'];
        redirect('admin/index.php');
    }
    sleep(1); // slow down password guessing
    $error = 'Username atau password salah.';
}

admin_start('Masuk', '', true);
show_error($error);
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" required autofocus value="<?= e(post('username')) ?>" autocomplete="username"></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"></div>
    <button class="btn">Masuk</button>
</form>
<?php admin_end();
