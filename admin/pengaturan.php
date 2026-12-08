<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$nav = ['home', 'tentang', 'menu', 'booking', 'store', 'press', 'blog', 'events'];
$pageTexts = [
    'text_booking_intro' => 'Booking: introduction', 'text_booking_button' => 'Booking: button', 'text_booking_done' => 'Booking: message after sending',
    'text_store_intro' => 'Store: introduction', 'text_store_button' => 'Store: order button', 'text_store_empty' => 'Store: when empty',
    'text_press_empty' => 'Press: when empty', 'text_blog_empty' => 'Journal: when empty', 'text_events_empty' => 'Events: when empty', 'text_menu_empty' => 'Menu: when empty',
];
$texts = ['site_name', 'tagline', 'description', 'cta_label', ...array_map(fn($k) => "nav_$k", $nav),
    'about_title', 'about', 'hours_title', 'hours', 'location_title', 'address', 'maps_url', 'instagram', 'whatsapp', 'lock_title', 'lock_message', 'slide_seconds', 'booking_max', ...array_keys($pageTexts)];
$switches = ['lock', 'show_tentang', 'show_booking', 'show_store', 'show_press', 'show_blog', 'show_events', 'loader', 'loader_refresh'];
$images = ['lock_photo' => 'upload_image', 'logo' => 'upload_logo', 'loader_image' => 'upload_logo', 'hero' => 'upload_image', 'about_photo' => 'upload_image'];
$required = ['site_name' => 'Shop name'];
foreach ($nav as $k) $required["nav_$k"] = 'Every navigation label';
$values = [];
foreach ([...$texts, ...$switches, ...array_keys($images), 'accent'] as $k) $values[$k] = setting($k);
$error = '';

if (is_post()) {
    csrf_check();

    if (post('action') === 'password') {
        $user = q('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify((string) ($_POST['current'] ?? ''), $user['password'])) {
            $error = 'Current password is wrong. Type the password you use now.';
        } elseif (strlen($new) < 8) {
            $error = 'Use at least 8 characters for the new password.';
        } else {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Password changed.');
            redirect('admin/pengaturan.php');
        }
    } else {
        foreach ($texts as $k) $values[$k] = str_replace("\r\n", "\n", post($k));
        foreach ($switches as $k) $values[$k] = empty($_POST[$k]) ? '0' : '1';
        $values['accent'] = isset(ACCENTS[post('accent')]) ? post('accent') : 'merah';

        foreach ($required as $k => $label) {
            if ($values[$k] === '') { $error = "$label is required."; break; }
        }
        if (!$error && $values['maps_url'] !== '' && !safe_link($values['maps_url'])) {
            $error = 'The Google Maps link must start with http:// or https://';
        }
        $lockPassword = post('lock_password');
        if (!$error && $lockPassword !== '' && strlen($lockPassword) < 6) {
            $error = 'Use at least 6 characters for the visitor password.';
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
                if (!empty($_POST['lock_password_remove'])) save_setting('lock_password', '');
                elseif ($lockPassword !== '') save_setting('lock_password', password_hash($lockPassword, PASSWORD_DEFAULT));
                array_map('delete_upload', $old);
                flash('Settings saved.');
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

admin_start('Settings', 'pengaturan');
show_error($error);
?>
<form method="post" enctype="multipart/form-data" data-guard>
    <?= csrf_field() ?>

    <section class="card" id="lock"><h2>Site lock</h2>
        <?php switch_field('lock', 'Lock the website', $values['lock'] === '1', 'Visitors see the maintenance screen. You still see the site while logged in.') ?>
        <?php text_field('lock_password', setting('lock_password') === '' ? 'Visitor password (optional)' : 'New visitor password (leave empty to keep the current one)', '', 'type="password" minlength="6" autocomplete="new-password"') ?>
        <?php if (setting('lock_password') !== '') switch_field('lock_password_remove', 'Remove the visitor password', false) ?>
        <?php text_field('lock_title', 'Heading', $values['lock_title'], 'maxlength="60"') ?>
        <?php text_field('lock_message', 'Message', $values['lock_message'], 'maxlength="200"') ?>
        <?php photo_field('lock_photo', 'Background photo', $values['lock_photo'] ?: null) ?>
    </section>

    <section class="card"><h2>Identity</h2>
        <?php text_field('site_name', 'Shop name', $values['site_name'], 'required') ?>
        <?php text_field('tagline', 'Tagline', $values['tagline']) ?>
        <?php text_field('description', 'Search engine description', $values['description']) ?>
        <?php photo_field('logo', 'Logo', $values['logo'] ?: null, 'image/png', 'Transparent PNG. Leave empty to use the Sanōma logo. Uploaded logos keep their own colours.') ?>
        <fieldset class="field"><legend>Main colour</legend>
            <div class="swatches">
            <?php foreach (ACCENTS as $key => [$color, , $name]): ?>
                <label><input type="radio" name="accent" value="<?= $key ?>"<?= $values['accent'] === $key ? ' checked' : '' ?>><span style="background:<?= $color ?>"></span><?= $name ?></label>
            <?php endforeach ?>
            </div>
        </fieldset>
    </section>

    <section class="card"><h2>Home</h2>
        <?php photo_field('hero', 'Full-screen photo (used when there are no slides)', $values['hero'] ?: null, 'image/jpeg,image/png,image/webp', 'Landscape works best. JPG, PNG, or WEBP.') ?>
        <p class="hint"><a href="<?= url('admin/content.php?type=slides') ?>">Manage slides</a></p>
        <?php text_field('slide_seconds', 'Seconds per slide', $values['slide_seconds'], 'type="number" min="3" max="30"') ?>
        <?php text_field('cta_label', 'Home button text (leave empty to hide)', $values['cta_label']) ?>
    </section>

    <section class="card"><h2>Navigation</h2>
        <div class="cols">
            <?php foreach ($nav as $k) text_field("nav_$k", ucfirst($k === 'tentang' ? 'about' : ($k === 'blog' ? 'journal' : $k)) . ' label', $values["nav_$k"], 'required maxlength="14"') ?>
        </div>
        <?php foreach (['tentang' => 'About', 'booking' => 'Booking', 'store' => 'Store', 'press' => 'Press', 'blog' => 'Journal', 'events' => 'Events'] as $k => $label) switch_field("show_$k", "Show the $label page", $values["show_$k"] === '1') ?>
    </section>

    <section class="card"><h2>About page</h2>
        <?php text_field('about_title', 'Heading (optional)', $values['about_title']) ?>
        <?php photo_field('about_photo', 'Photo', $values['about_photo'] ?: null) ?>
        <div class="field"><label for="about">Your story</label><textarea id="about" name="about" rows="8"><?= e($values['about']) ?></textarea></div>
    </section>

    <section class="card"><h2>Page text</h2>
        <?php foreach ($pageTexts as $k => $label) text_field($k, $label, $values[$k], 'maxlength="200"') ?>
        <?php text_field('booking_max', 'Booking: most guests per request', $values['booking_max'], 'type="number" min="1" max="200"') ?>
    </section>

    <section class="card"><h2>Hours, location, and contact</h2>
        <div class="cols">
            <?php text_field('hours_title', 'Hours heading', $values['hours_title']) ?>
            <?php text_field('location_title', 'Location heading', $values['location_title']) ?>
        </div>
        <div class="cols">
            <div class="field"><label for="hours">Opening hours</label><textarea id="hours" name="hours" rows="3"><?= e($values['hours']) ?></textarea></div>
            <div class="field"><label for="address">Address</label><textarea id="address" name="address" rows="3"><?= e($values['address']) ?></textarea></div>
        </div>
        <?php text_field('maps_url', 'Google Maps link', $values['maps_url'], 'type="url" placeholder="https://maps.app.goo.gl/…"') ?>
        <div class="cols">
            <?php text_field('instagram', 'Instagram username', $values['instagram'], 'placeholder="without @" autocapitalize="none" spellcheck="false"') ?>
            <?php text_field('whatsapp', 'WhatsApp number', $values['whatsapp'], 'type="tel" inputmode="tel" placeholder="62812…"') ?>
        </div>
    </section>

    <section class="card"><h2>Loading screen</h2>
        <?php switch_field('loader', 'Show the intro animation', $values['loader'] === '1', 'Visitors can tap or click to skip it.') ?>
        <?php photo_field('loader_image', 'Intro image', $values['loader_image'] ?: null, 'image/png', 'Transparent PNG, up to 5 MB. Shows centred on the main colour, then slides to the corner. Leave empty to use the three-finger hand.') ?>
        <?php switch_field('loader_refresh', 'Replay when the page is refreshed', $values['loader_refresh'] === '1') ?>
    </section>

    <div class="savebar"><button class="btn">Save settings</button></div>
</form>

<form method="post" class="card">
    <?= csrf_field() ?>
    <h2>Password</h2>
    <div class="cols">
        <?php text_field('current', 'Current password', '', 'type="password" required autocomplete="current-password"') ?>
        <?php text_field('new', 'New password (8+ characters)', '', 'type="password" required minlength="8" autocomplete="new-password"') ?>
    </div>
    <button class="btn plain" name="action" value="password">Change password</button>
</form>
<?php admin_end();
