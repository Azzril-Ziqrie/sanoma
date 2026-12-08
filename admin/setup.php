<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';

if (has_user()) redirect('admin/login.php');

// The first account can only be created from the server machine itself.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('The first admin account can only be created on the server itself (open it via http://localhost).');
}

$error = '';
if (is_post()) {
    csrf_check();
    $user = post('username');
    $pass = (string) ($_POST['password'] ?? '');
    if ($user === '' || strlen($pass) < 8) {
        $error = 'Enter a username and a password of at least 8 characters.';
    } elseif ($pass !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'The passwords do not match.';
    } else {
        q('INSERT INTO users (username, password) VALUES (?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('Account created. You can log in now.');
        redirect('admin/login.php');
    }
}

admin_start('Create admin account', '', true);
show_error($error);
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" required value="<?= e(post('username')) ?>" autocomplete="username"></div>
    <div class="field"><label for="password">Password (8+ characters)</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="confirm">Repeat password</label><input type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
    <button class="btn">Create account</button>
</form>
<?php admin_end();
