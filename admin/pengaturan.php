<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$texts = ['site_name', 'tagline', 'description', 'cta_label', 'nav_home', 'nav_menu', 'nav_blog', 'nav_tentang',
    'about_title', 'about', 'hours_title', 'hours', 'location_title', 'address', 'maps_url', 'instagram', 'whatsapp'];
$switches = ['show_blog', 'show_tentang', 'loader', 'loader_refresh'];
$images = ['logo' => 'upload_logo', 'loader_image' => 'upload_logo', 'hero' => 'upload_image', 'about_photo' => 'upload_image'];
$required = ['site_name' => 'Nama toko', 'nav_home' => 'Label beranda', 'nav_menu' => 'Label menu', 'nav_blog' => 'Label blog', 'nav_tentang' => 'Label tentang'];

$values = [];
foreach ([...$texts, ...$switches, ...array_keys($images), 'accent'] as $k) $values[$k] = setting($k);
$error = '';

if (is_post()) {
    csrf_check();

    if (post('action') === 'password') {
        $user = q('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify((string) ($_POST['current'] ?? ''), $user['password'])) {
            $error = 'Password lama salah. Ketik ulang password yang sekarang dipakai.';
        } elseif (strlen($new) < 8) {
            $error = 'Pilih password baru minimal 8 karakter.';
        } else {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Password diganti.');
            redirect('admin/pengaturan.php');
        }
    } else {
        foreach ($texts as $k) $values[$k] = str_replace("\r\n", "\n", post($k));
        foreach ($switches as $k) $values[$k] = empty($_POST[$k]) ? '0' : '1';
        $values['accent'] = isset(ACCENTS[post('accent')]) ? post('accent') : 'merah';

        foreach ($required as $k => $label) {
            if ($values[$k] === '') { $error = "$label tidak boleh kosong."; break; }
        }
        if (!$error && $values['maps_url'] !== '' && !safe_link($values['maps_url'])) {
            $error = 'Link Google Maps harus diawali http:// atau https://';
        }
        if (!$error) {
            $new = [];
            try {
                $old = [];
                foreach ($images as $field => $upload) {
                    $before = $values[$field] ?: null;
                    [$value, $remove] = photo_change($field, $before, $upload);
                    if ($value && $value !== $before) $new[] = $value;
                    $values[$field] = (string) $value;
                    $old[] = $remove;
                }
                foreach ($values as $k => $v) save_setting($k, $v);
                array_map('delete_upload', $old);
                flash('Pengaturan disimpan.');
                redirect('admin/pengaturan.php');
            } catch (RuntimeException $ex) {
                // Nothing was saved, so drop files uploaded during this attempt and keep the old ones.
                array_map('delete_upload', $new);
                foreach (array_keys($images) as $field) $values[$field] = setting($field);
                $error = $ex->getMessage();
            }
        }
    }
}

admin_start('Pengaturan', 'pengaturan');
show_error($error);
?>
<form method="post" enctype="multipart/form-data" data-guard>
    <?= csrf_field() ?>

    <section class="card"><h2>Identitas</h2>
        <?php text_field('site_name', 'Nama toko', $values['site_name'], 'required') ?>
        <?php text_field('tagline', 'Tagline', $values['tagline']) ?>
        <?php text_field('description', 'Deskripsi untuk mesin pencari', $values['description']) ?>
        <?php photo_field('logo', 'Logo', $values['logo'] ?: null, 'image/png', 'PNG transparan. Kosongkan untuk memakai logo Sanōma. Logo yang diunggah tampil dengan warna aslinya.') ?>
        <fieldset class="field"><legend>Warna utama</legend>
            <div class="swatches">
            <?php foreach (ACCENTS as $key => [$color, , $name]): ?>
                <label><input type="radio" name="accent" value="<?= $key ?>"<?= $values['accent'] === $key ? ' checked' : '' ?>><span style="background:<?= $color ?>"></span><?= $name ?></label>
            <?php endforeach ?>
            </div>
        </fieldset>
    </section>

    <section class="card"><h2>Beranda</h2>
        <?php photo_field('hero', 'Foto layar penuh', $values['hero'] ?: null, 'image/jpeg,image/png,image/webp', 'Sebaiknya foto landscape. JPG, PNG, atau WEBP.') ?>
        <?php text_field('cta_label', 'Teks tombol menu (kosongkan untuk menyembunyikan)', $values['cta_label']) ?>
    </section>

    <section class="card"><h2>Navigasi</h2>
        <div class="cols">
            <?php text_field('nav_home', 'Label beranda', $values['nav_home'], 'required maxlength="14"') ?>
            <?php text_field('nav_menu', 'Label menu', $values['nav_menu'], 'required maxlength="14"') ?>
            <?php text_field('nav_blog', 'Label blog', $values['nav_blog'], 'required maxlength="14"') ?>
            <?php text_field('nav_tentang', 'Label tentang', $values['nav_tentang'], 'required maxlength="14"') ?>
        </div>
        <?php switch_field('show_blog', 'Tampilkan halaman blog', $values['show_blog'] === '1') ?>
        <?php switch_field('show_tentang', 'Tampilkan halaman tentang', $values['show_tentang'] === '1') ?>
    </section>

    <section class="card"><h2>Halaman tentang</h2>
        <?php text_field('about_title', 'Judul (boleh kosong)', $values['about_title']) ?>
        <?php photo_field('about_photo', 'Foto', $values['about_photo'] ?: null) ?>
        <div class="field"><label for="about">Cerita toko</label><textarea id="about" name="about" rows="8"><?= e($values['about']) ?></textarea></div>
    </section>

    <section class="card"><h2>Jam, lokasi, dan kontak</h2>
        <div class="cols">
            <?php text_field('hours_title', 'Judul jam buka', $values['hours_title']) ?>
            <?php text_field('location_title', 'Judul lokasi', $values['location_title']) ?>
        </div>
        <div class="cols">
            <div class="field"><label for="hours">Jam buka</label><textarea id="hours" name="hours" rows="3"><?= e($values['hours']) ?></textarea></div>
            <div class="field"><label for="address">Alamat</label><textarea id="address" name="address" rows="3"><?= e($values['address']) ?></textarea></div>
        </div>
        <?php text_field('maps_url', 'Link Google Maps', $values['maps_url'], 'type="url" placeholder="https://maps.app.goo.gl/…"') ?>
        <div class="cols">
            <?php text_field('instagram', 'Username Instagram', $values['instagram'], 'placeholder="tanpa @" autocapitalize="none" spellcheck="false"') ?>
            <?php text_field('whatsapp', 'Nomor WhatsApp', $values['whatsapp'], 'type="tel" inputmode="tel" placeholder="62812…"') ?>
        </div>
    </section>

    <section class="card"><h2>Loading screen</h2>
        <?php switch_field('loader', 'Tampilkan animasi pembuka', $values['loader'] === '1', 'Pengunjung bisa melewatinya dengan ketuk atau klik.') ?>
        <?php photo_field('loader_image', 'Gambar pembuka', $values['loader_image'] ?: null, 'image/png', 'PNG transparan, maksimal 5 MB. Tampil di tengah layar warna utama, lalu meluncur ke pojok. Kosongkan untuk memakai tangan tiga jari.') ?>
        <?php switch_field('loader_refresh', 'Putar lagi saat halaman di-refresh', $values['loader_refresh'] === '1') ?>
    </section>

    <div class="savebar"><button class="btn">Simpan pengaturan</button></div>
</form>

<form method="post" class="card">
    <?= csrf_field() ?>
    <h2>Password</h2>
    <div class="cols">
        <?php text_field('current', 'Password lama', '', 'type="password" required autocomplete="current-password"') ?>
        <?php text_field('new', 'Password baru (min. 8 karakter)', '', 'type="password" required minlength="8" autocomplete="new-password"') ?>
    </div>
    <button class="btn plain" name="action" value="password">Ganti password</button>
</form>
<?php admin_end();
