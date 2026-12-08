<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$link = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . '://' . $host . url('menu.php');
$local = (bool) preg_match('/^(localhost|127\.|\[::1\])/i', $host);

admin_start('QR code', 'qr');
?>
<?php if ($local): ?><p class="flash err">This address only works on this computer. Replace it with your website address before printing.</p><?php endif ?>
<?php if (setting('lock') === '1'): ?><p class="flash err">Guests who scan will see the lock screen until the website is unlocked.</p><?php endif ?>

<section class="card">
    <?php text_field('qr_link', 'Menu address', $link, 'type="url" spellcheck="false"') ?>
    <div class="qr-card">
        <p><strong><?= e(setting('site_name')) ?></strong></p>
        <canvas id="qr" role="img" aria-label="QR code that opens the menu"></canvas>
        <p>Scan for our menu</p>
    </div>
    <p>
        <button type="button" class="btn" id="qr-download">Download PNG</button>
        <button type="button" class="btn plain" id="qr-print">Print table card</button>
    </p>
</section>
<script src="<?= asset('assets/js/vendor/qrcode.js') ?>"></script>
<script src="<?= asset('assets/js/qr.js') ?>"></script>
<?php admin_end();
