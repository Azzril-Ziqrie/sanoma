<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const DB_FILE = ROOT . '/data/sanoma.sqlite';
const UPLOAD_DIR = ROOT . '/uploads';

date_default_timezone_set('Asia/Jakarta');

session_name('sanoma');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

/** Base URL path of the app, works both in /sanoma (XAMPP) and at the root (php -S). */
function base(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $dir = preg_replace('#/admin$#', '', $dir);
        $base = rtrim($dir, '/') . '/';
    }
    return $base;
}

/** Page addresses are written without ".php"; .htaccess maps them back to the file. */
function url(string $path = ''): string
{
    return base() . preg_replace(['#(^|/)index\.php(?=$|[?\#])#', '#\.php(?=$|[?\#])#'], ['$1', ''], $path);
}

function asset(string $path): string
{
    $file = ROOT . '/' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function redirect(string $path): never { header('Location: ' . url($path)); exit; }

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    if (!is_writable(dirname(DB_FILE))) {
        http_response_code(500);
        exit('The server cannot write to data/. See "Folder permissions" in README.md.');
    }
    $new = !is_file(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    if ($new) @chmod(DB_FILE, 0666);

    if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE name = 'users'")->fetch()) {
        require_once __DIR__ . '/schema.php';
        install_schema($pdo);
    } elseif ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
        require_once __DIR__ . '/schema.php';
        migrate_to_blog($pdo);
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 3) {
        require_once __DIR__ . '/schema.php';
        add_links($pdo);
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 4) {
        require_once __DIR__ . '/schema.php';
        add_sections_in_english($pdo);
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 5) {
        require_once __DIR__ . '/schema.php';
        add_slides($pdo);
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 6) {
        require_once __DIR__ . '/schema.php';
        add_starter_slides($pdo);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function settings(): array
{
    static $s = null;
    return $s ??= q('SELECT key, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Used for any setting that has not been saved from the dashboard yet. */
const DEFAULTS = [
    'site_name' => 'Sanōma',
    'description' => 'Sanōma, coffee & matcha bar.',
    'accent' => 'merah',
    'logo' => '',
    'cta_label' => 'Book a table',
    'nav_home' => 'Home',
    'nav_tentang' => 'About',
    'nav_menu' => 'Menu',
    'nav_booking' => 'Booking',
    'nav_store' => 'Store',
    'nav_press' => 'Press',
    'nav_blog' => 'Journal',
    'nav_events' => 'Events',
    'show_tentang' => '1',
    'show_booking' => '1',
    'show_store' => '1',
    'show_press' => '1',
    'show_blog' => '1',
    'show_events' => '1',
    'about_title' => '',
    'slide_seconds' => '5',
    'lock' => '0',
    'lock_title' => 'Under maintenance',
    'lock_message' => 'We are getting things ready. Please check back soon.',
    'lock_photo' => '',
    'lock_password' => '',
    'text_booking_intro' => 'Request a table. It is booked once we confirm by phone or WhatsApp.',
    'text_booking_button' => 'Request table',
    'text_booking_done' => 'We will contact you to confirm.',
    'booking_max' => '20',
    'text_store_intro' => 'Order on WhatsApp. We confirm stock, payment, and delivery there.',
    'text_store_button' => 'Order',
    'text_store_empty' => 'Merch is on the way.',
    'text_press_empty' => 'No press coverage yet.',
    'text_blog_empty' => 'The first story is coming soon.',
    'text_events_empty' => 'No upcoming events. Check back soon.',
    'text_menu_empty' => 'The menu is coming soon.',
    'hours_title' => 'Opening hours',
    'location_title' => 'Location',
    'loader' => '1',
    'loader_image' => '',
    'links_title' => 'Come say hi.',
    'links_photo' => '',
    'loader_refresh' => '1',
];

/** Brand colours from the identity kit. [block colour, text colour on dark appearance] */
const ACCENTS = [
    'merah'  => ['#6d1e1b', '#eaa59d', 'Red brown'],
    'matcha' => ['#315429', '#a9cf9c', 'Matcha'],
    'hitam'  => ['#171716', '#efe1bf', 'Black'],
];

function setting(string $key): string { return (string) (settings()[$key] ?? DEFAULTS[$key] ?? ''); }

function save_setting(string $key, string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}

function accent_style(): string
{
    [$block, $onDark] = ACCENTS[setting('accent')] ?? ACCENTS['merah'];
    return ":root{--brand:$block;--accent-on-dark:$onDark}";
}

/** Category names in the order chosen in the dashboard; unknown ones go last. */
function ordered_categories(array $names): array
{
    $order = array_flip(qa_list(setting('category_order') ?: '[]'));
    usort($names, fn($a, $b) => [$order[$a] ?? PHP_INT_MAX, $a] <=> [$order[$b] ?? PHP_INT_MAX, $b]);
    return $names;
}

function rupiah(int $n): string { return 'Rp ' . number_format($n, 0, ',', '.'); }

function format_date(string $date): string
{
    $t = strtotime($date) ?: time();
    return date('j M Y', $t);
}

/** Only allow http(s) links coming from the dashboard. */
function safe_link(string $u): string { return preg_match('#^https?://#i', $u) ? $u : ''; }

/**
 * Turns what was typed for a link into a safe address, or '' if it is not allowed.
 * Accepts http(s), mailto, tel, a page of this site (menu.php) and a bare domain.
 */
function link_address(string $u): string
{
    $u = trim($u);
    if ($u === '' || preg_match('/[\s<>"]/', $u)) return '';
    if (preg_match('#^(https?://[^/]|mailto:.|tel:.)#i', $u)) return $u;
    if (preg_match('#^[a-z0-9_-]+\.php([?\#].*)?$#i', $u)) return $u;
    if (preg_match('#^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}([/?\#].*)?$#i', $u)) return "https://$u";
    return '';
}

/** Lines of "Label | address". Returns null when a line is not in that form. */
function sub_links(string $text): ?array
{
    $list = [];
    foreach (preg_split('/\R/', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
        [$label, $address] = array_map('trim', explode('|', $line, 2) + [1 => '']);
        if ($label === '' || link_address($address) === '') return null;
        $list[] = [$label, link_address($address)];
    }
    return $list;
}

/* ---------- auth & csrf ---------- */

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('The form session expired (or the file is too large). Go back, reload the page, and try again.');
    }
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function has_user(): bool { return (bool) q('SELECT 1 FROM users LIMIT 1')->fetch(); }

function logged_in(): bool { return !empty($_SESSION['uid']); }

function require_login(): void
{
    if (!has_user()) redirect('admin/setup.php');
    if (!logged_in()) redirect('admin/login.php');
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- input ---------- */

function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/* ---------- uploads ---------- */

/**
 * Validate an uploaded image, re-encode it (strips anything that is not pixel data)
 * and return the new file name. Returns null when no file was chosen.
 */
function upload_image(string $field, int $maxSide = 2000): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Keep the photo under ' . ini_get('upload_max_filesize') . '.');
    if ($f['size'] > 10 * 1024 * 1024) throw new RuntimeException('Photos can be up to 10 MB.');

    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Use a JPG, PNG, or WEBP photo.');
    if ($info[0] * $info[1] > 40_000_000) throw new RuntimeException('The photo is too large (40 megapixels maximum).');

    ini_set('memory_limit', '512M');
    $im = @$types[$info[2]]($f['tmp_name']);
    if (!$im) throw new RuntimeException('The photo could not be read.');
    imagepalettetotruecolor($im);

    // Phone photos store rotation in EXIF.
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int) (@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) $im = imagerotate($im, $angle, 0);
    }

    $w = imagesx($im);
    $h = imagesy($im);
    $k = min(1, $maxSide / max($w, $h));
    $out = imagecreatetruecolor((int) round($w * $k), (int) round($h * $k));
    imagefill($out, 0, 0, imagecolorallocate($out, 0xED, 0xE9, 0xE2));
    imagecopyresampled($out, $im, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);

    if (!is_writable(UPLOAD_DIR)) throw new RuntimeException('The server cannot write to uploads/.');
    $name = bin2hex(random_bytes(12)) . '.jpg';
    if (!imagejpeg($out, UPLOAD_DIR . '/' . $name, 85)) throw new RuntimeException('The photo could not be saved.');
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return $name;
}

/** Logos need transparency, so they stay PNG. */
function upload_logo(string $field): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Logo upload failed. Choose a PNG under 5 MB.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] * $info[1] > 16_000_000) throw new RuntimeException('The logo must be a transparent PNG, 16 megapixels maximum.');
    $im = @imagecreatefrompng($f['tmp_name']);
    if (!$im) throw new RuntimeException('The logo could not be read.');
    imagepalettetotruecolor($im);
    $w = imagesx($im);
    $h = imagesy($im);
    $k = min(1, 900 / max($w, $h));
    $out = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $im, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
    if (!is_writable(UPLOAD_DIR)) throw new RuntimeException('The server cannot write to uploads/.');
    $name = bin2hex(random_bytes(12)) . '.png';
    if (!imagepng($out, UPLOAD_DIR . '/' . $name, 9)) throw new RuntimeException('The logo could not be saved.');
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return $name;
}

function delete_upload(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{24}\.(jpg|png)$/', $name)) @unlink(UPLOAD_DIR . '/' . $name);
}

function photo_url(?string $name): string { return $name ? url('uploads/' . rawurlencode($name)) : ''; }

function slugify(string $s): string
{
    $s = strtolower((string) (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s));
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-') ?: 'blog';
}

function unique_slug(string $base, int $ignoreId = 0): string
{
    $slug = $base;
    for ($i = 2; q('SELECT 1 FROM posts WHERE slug = ? AND id <> ?', [$slug, $ignoreId])->fetch(); $i++) {
        $slug = "$base-$i";
    }
    return $slug;
}

/** Plain text to HTML: blank line = new paragraph, a line starting with "## " = subheading. */
function body_html(string $text): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $text))) ?: [] as $block) {
        $block = trim($block);
        if ($block === '') continue;
        $html .= str_starts_with($block, '## ') && !str_contains($block, "\n")
            ? '<h2>' . e(substr($block, 3)) . '</h2>'
            : '<p>' . nl2br(e($block)) . '</p>';
    }
    return $html;
}

function qa_list(string $json): array
{
    $list = json_decode($json, true);
    return is_array($list) ? $list : [];
}

/* ---------- site lock ---------- */
// Visitors see the maintenance screen; the dashboard and a logged in admin are not affected.
// With a lock password set, visitors who type it get in. Changing the password locks them out again.
if (PHP_SAPI !== 'cli' && basename(dirname((string) $_SERVER['SCRIPT_FILENAME'])) !== 'admin' && !logged_in() && setting('lock') === '1') {
    $hash = setting('lock_password');
    if ($hash !== '' && hash_equals($hash, (string) ($_SESSION['unlocked'] ?? ''))) return;
    $wrong = false;
    if ($hash !== '' && is_post() && isset($_POST['lock_password'])) {
        csrf_check();
        if (password_verify(post('lock_password'), $hash)) {
            session_regenerate_id(true);
            $_SESSION['unlocked'] = $hash;
            // Back to the page that was asked for; "//host" would leave the site.
            $to = (string) $_SERVER['REQUEST_URI'];
            header('Location: ' . (preg_match('#^/(?![/\\\\])#', $to) ? $to : base()), true, 303);
            exit;
        }
        sleep(2); // slows down guessing
        $wrong = true;
    }
    require __DIR__ . '/maintenance.php';
    exit;
}
